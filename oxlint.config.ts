import oxlintConfig from '@readme/oxlint-config';
import oxlintConfigVitest from '@readme/oxlint-config/testing/vitest';
import oxlintConfigTS from '@readme/oxlint-config/typescript';
import { defineConfig } from 'oxlint';

export default defineConfig({
  extends: [oxlintConfig],
  options: {
    reportUnusedDisableDirectives: 'error',
  },
  ignorePatterns: [
    'coverage/',
    'dist/',
    'packages/node/src/.api/',
    'packages/sdk-snippets/src/targets/**/fixtures/',
    'packages/php/',
    'packages/python/',
    'packages/ruby/',
    'packages/java/',
    'packages/dotnet/',
    'packages/kong-plugin/',
  ],
  categories: {
    suspicious: 'error',
  },
  env: {
    browser: true,
    commonjs: true,
    es2022: true,
    node: true,
  },
  overrides: [
    {
      // The Node SDK and snippet generator are TypeScript. The Cloudflare worker is CommonJS.
      files: ['**/*.{ts,tsx,mts,cts}'],
      ...oxlintConfigTS,
      rules: oxlintConfigTS.rules,
    },
    {
      files: ['**/*.{test,spec}.{js,ts}', '**/test/**/*.{js,ts}'],
      ...oxlintConfigVitest,
      rules: oxlintConfigVitest.rules,
    },
    {
      // The Node SDK still depends on lodash path helpers (`get`, `omit`, and friends).
      files: ['packages/node/**/*.{js,ts}'],
      rules: {
        'no-underscore-dangle': [
          'error',
          {
            allow: ['_id', '_body', '__bodyCache', '_form_encoded', '_json', '_text', '_version'],
          },
        ],
        'you-dont-need-lodash-underscore/get': 'off',
        'you-dont-need-lodash-underscore/omit': 'off',
      },
    },
    {
      // HAR construction passes helpers and types between these modules.
      files: [
        'packages/node/src/lib/construct-payload.ts',
        'packages/node/src/lib/process-request.ts',
        'packages/node/src/lib/process-response.ts',
      ],
      rules: {
        'import/no-cycle': 'off',
      },
    },
    {
      files: ['packages/node/test/**/*.{js,ts}'],
      rules: {
        'default-param-last': 'off',
      },
    },
    {
      files: ['packages/cloudflare-worker/src/**/*.js', 'packages/cloudflare-worker/test/**/*.js'],
      env: {
        browser: true,
        worker: true,
      },
      globals: {
        HOST: 'writable',
        INSTALL_OPTIONS: 'readonly',
        VERSION: 'readonly',
      },
      rules: {
        'no-console': 'off',
        'no-restricted-globals': 'off',
        'no-use-before-define': ['error', 'nofunc'],
      },
    },
    {
      files: ['test/**/*.js'],
      rules: {
        'no-underscore-dangle': 'off',
      },
    },
  ],
});
