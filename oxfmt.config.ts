import oxfmtConfig from '@readme/oxlint-config/oxfmt';
import { defineConfig } from 'oxfmt';

export default defineConfig(
  Object.assign(structuredClone(oxfmtConfig), {
    sortImports: {
      ...oxfmtConfig.sortImports,
    },
    ignorePatterns: [
      'coverage/',
      'dist/',
      'packages/cloudflare-worker/coverage/',
      'packages/cloudflare-worker/dist/',
      'packages/node/src/.api/',
      'packages/node/coverage/',
      'packages/node/dist/',
      'packages/php/examples/',
      'packages/php/vendor/',
      'packages/python/.pytest_cache/',
      'packages/sdk-snippets/src/targets/**/fixtures/',
      'CHANGELOG.md',
      'venv',
      // Prettier previously formatted only JS, TS, and Markdown. JSON and YAML here include
      // language fixtures and HAR schemas that must stay byte-for-byte stable.
      '**/*.json',
      '**/*.{yml,yaml}',
    ],
  }),
);
