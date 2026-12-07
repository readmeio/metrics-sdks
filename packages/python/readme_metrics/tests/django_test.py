from datetime import UTC, datetime, timedelta
import sys
import time
from unittest.mock import Mock, AsyncMock

import django
import pytest
from django.apps import apps
from django.conf import settings
from django.http import HttpResponse
from django.test import AsyncRequestFactory, RequestFactory

from readme_metrics import MetricsApiConfig
from readme_metrics.django import MetricsMiddleware
from readme_metrics.ResponseInfoWrapper import ResponseInfoWrapper

if not settings.configured:
    settings.configure(SECRET_KEY="test", ALLOWED_HOSTS=["testserver"])
if not apps.ready:
    django.setup()

mock_config = MetricsApiConfig(
    "README_API_KEY",
    lambda req: {"id": "123", "label": "testuser", "email": "user@email.com"},
    buffer_length=1000,
)


def _django_view(request):  # pylint: disable=unused-argument
    return HttpResponse(
        b'{"message":"hello world"}',
        status=200,
        headers={"X-Header": "X Value!"},
    )


async def _django_async_view(request):
    return _django_view(request)


class TestDjangoMiddleware:
    def setup_middleware(self, is_async=False):
        response = AsyncMock() if is_async else Mock()
        response.headers = {"X-Header": "X Value!"}
        response.content = b""
        get_response = (
            AsyncMock(return_value=response)
            if is_async
            else Mock(return_value=response)
        )

        middleware = MetricsMiddleware(get_response, config=mock_config)
        middleware.metrics_core = Mock()
        return middleware

    def validate_metrics(self, middleware, request, is_async=False):
        if is_async:
            # the middleware should await get_response(request)
            middleware.get_response.assert_awaited_once_with(request)
        else:
            # the middleware should call get_response(request)
            middleware.get_response.assert_called_once_with(request)

        # the middleware should set request.rm_start_dt to roughly the current
        # datetime
        assert hasattr(request, "rm_start_dt")
        req_start_dt = datetime.strptime(request.rm_start_dt, "%Y-%m-%dT%H:%M:%SZ")
        current_dt = datetime.now(UTC).replace(tzinfo=None)
        # The stored timestamp has second precision, so this can read as just
        # over one second when the check crosses a second boundary.
        assert abs(current_dt - req_start_dt) < timedelta(seconds=2)

        # the middleware should set request.rm_start_ts to roughly the current
        # unix timestamp, in milliseconds
        assert hasattr(request, "rm_start_ts")
        req_start_millis = request.rm_start_ts
        current_millis = time.time() * 1000.0
        assert abs(current_millis - req_start_millis) < 1000.00

        # ensure that the middleware called metrics_core.process() with the
        # current request, and a ResponseInfoWrapper with properties matching
        # the current response
        middleware.metrics_core.process.assert_called_once()
        call_args = middleware.metrics_core.process.call_args
        assert len(call_args[0]) == 2
        assert call_args[0][0] == request
        assert isinstance(call_args[0][1], ResponseInfoWrapper)
        assert call_args[0][1].headers.get("X-Header") == "X Value!"
        assert (
            getattr(request, "rm_content_length") == request.headers["Content-Length"]
        )

    def test_sync(self):
        middleware = self.setup_middleware()

        request = Mock()
        request.headers = {"Content-Length": "123"}
        middleware(request)

        self.validate_metrics(middleware, request)

    @pytest.mark.asyncio
    async def test_async(self):
        middleware = self.setup_middleware(is_async=True)

        request = AsyncMock()
        request.headers = {"Content-Length": "123"}
        await middleware(request)

        self.validate_metrics(middleware, request, is_async=True)

    def test_missing_content_length(self):
        middleware = MetricsMiddleware(Mock(), config=mock_config)
        request = Mock()
        request.headers = {}
        middleware(request)
        assert getattr(request, "rm_content_length") == "0"

    def test_options_request(self):
        middleware = MetricsMiddleware(Mock(), config=mock_config)
        middleware.metrics_core = Mock()
        request = Mock()
        request.method = "OPTIONS"
        middleware(request)
        assert not middleware.metrics_core.process.called

    def test_real_request(self):
        # Python 3.11 resolves the Django extra to 5.2. Newer Pythons get 6.1,
        # the first release that supports 3.15.
        if sys.version_info < (3, 12):
            assert django.VERSION[:2] == (5, 2)
        else:
            assert django.VERSION[:2] >= (6, 1)

        middleware = MetricsMiddleware(_django_view, config=mock_config)
        middleware.metrics_core = Mock()
        request = RequestFactory().post(
            "/",
            data=b'{"ok":true}',
            content_type="application/json",
        )
        response = middleware(request)

        assert response.status_code == 200
        assert response.content == b'{"message":"hello world"}'
        middleware.metrics_core.process.assert_called_once()
        recorded_request, info = middleware.metrics_core.process.call_args[0]
        assert recorded_request is request
        assert isinstance(info, ResponseInfoWrapper)
        assert info.body == '{"message":"hello world"}'
        assert info.status == 200
        assert info.headers.get("X-Header") == "X Value!"
        assert getattr(request, "rm_body") == b'{"ok":true}'

    @pytest.mark.asyncio
    async def test_real_async_request(self):
        middleware = MetricsMiddleware(_django_async_view, config=mock_config)
        middleware.metrics_core = Mock()
        request = AsyncRequestFactory().get("/")
        response = await middleware(request)

        assert response.status_code == 200
        assert response.content == b'{"message":"hello world"}'
        middleware.metrics_core.process.assert_called_once()
        recorded_request, info = middleware.metrics_core.process.call_args[0]
        assert recorded_request is request
        assert info.body == '{"message":"hello world"}'
