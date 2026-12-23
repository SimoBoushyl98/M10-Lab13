// Configuration ESLint (format « flat config » d'ESLint 9) : analyse statique lancée par la CI avant les tests (LAB 13, étape 8).
const js = require('@eslint/js');
const globals = require('globals');

module.exports = [
  // Règles recommandées d'ESLint : variables inutilisées, code inaccessible, comparaisons douteuses…
  js.configs.recommended,

  // Code de l'API : CommonJS exécuté par Node 20
  {
    files: ['**/*.js'],
    languageOptions: {
      ecmaVersion: 2023,
      sourceType: 'commonjs',
      globals: { ...globals.node },
    },
    rules: {
      // Une variable inutilisée est souvent un oubli ; le préfixe _ marque un paramètre volontairement ignoré
      'no-unused-vars': ['error', { argsIgnorePattern: '^_' }],
      // == convertit les types en silence : on exige ===
      eqeqeq: ['error', 'always'],
      'prefer-const': 'error',
      'no-var': 'error',
    },
  },

  // Tests Mocha : describe/it/beforeEach sont des globales fournies par Mocha
  {
    files: ['test/**/*.js'],
    languageOptions: { globals: { ...globals.mocha } },
  },

  // Dossiers générés : jamais analysés
  { ignores: ['node_modules/', 'reports/', 'coverage/'] },
];
