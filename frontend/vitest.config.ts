import react from '@vitejs/plugin-react';
import { defineConfig } from 'vitest/config';

export default defineConfig({
  plugins: [react()],
  test: {
    environment: 'node',
    environmentMatchGlobs: [
      ['**/*.test.tsx', 'jsdom'],
      ['**/hooks/**/*.test.ts', 'jsdom'],
    ],
    setupFiles: ['./src/test/setup.ts'],
  },
});