import type { Configuration } from 'lint-staged';

const config: Configuration = {
  '{src,tests,config,routes}/**/*.php': [
    './vendor/bin/pint',
    () => './vendor/bin/phpstan analyse --memory-limit=512M'
  ],
  '*.md': (filenames) => {
    const files = filenames.filter(
      (f) => !/(?:^|\/)(README|AGENTS)\.md$/.test(f)
    );
    return files.length > 0 ? `pnpm exec oxfmt ${files.join(' ')}` : [];
  },
  '*.{json,jsonc,yml,yaml}': (filenames) => {
    const files = filenames.filter(
      (f) => !f.includes('pnpm-lock.yaml') && !f.includes('/tests/fixtures/')
    );
    return files.length > 0 ? `pnpm exec oxfmt ${files.join(' ')}` : [];
  },
  '*.{js,ts,mjs,cjs}': (filenames) => [
    `pnpm exec oxlint --fix --deny-warnings ${filenames.join(' ')}`,
    `pnpm exec oxfmt ${filenames.join(' ')}`
  ]
};

export default config;
