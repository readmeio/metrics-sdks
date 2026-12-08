import re
from pathlib import Path

from setuptools import setup

with open("README.md", "r") as fh:
    long_description = fh.read()

# Read the version from source instead of importing the package. Importing
# readme_metrics pulls in Werkzeug, which is not available in an isolated build.
version_match = re.search(
    r'^__version__\s*=\s*[\'"]([^\'"]+)[\'"]',
    Path("readme_metrics/__init__.py").read_text(encoding="utf-8"),
    re.MULTILINE,
)
if version_match is None:
    raise RuntimeError("Unable to find __version__ in readme_metrics/__init__.py")
version = version_match.group(1)

setup(
    name="readme-metrics",
    version=version,
    author="ReadMe",
    author_email="support@readme.io",
    description="ReadMe API Metrics SDK",
    long_description=long_description,
    long_description_content_type="text/markdown",
    url="https://github.com/readmeio/metrics-sdks/tree/main/packages/python",
    packages=["readme_metrics"],
    python_requires=">=3.11",
    classifiers=[
        "Programming Language :: Python :: 3",
        "Programming Language :: Python :: 3 :: Only",
        "Programming Language :: Python :: 3.11",
        "Programming Language :: Python :: 3.12",
        "Programming Language :: Python :: 3.13",
        "Programming Language :: Python :: 3.14",
        "Programming Language :: Python :: 3.15",
    ],
    # Django 6.1 is the first release with Python 3.15 support. 5.2 remains
    # valid on 3.11–3.14, including an already-installed 5.2.
    install_requires=["requests>=2.34.2", "Werkzeug>=3.1.9"],
    extras_require={
        "Flask": ["Flask>=3.1.3"],
        "Django": [
            "Django>=6.1.4; python_version >= '3.15'",
            "Django>=5.2.10; python_version < '3.15'",
        ],
    },
)
