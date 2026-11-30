import { execSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';

/**
 * Deja una base E2E conocida: esquema completo, seeders de catálogo/roles y un
 * Director bootstrap. El Bibliotecario y el Lector los crea la suite por UI.
 */
export default function globalSetup(): void {
  const root = fs.existsSync(path.join(process.cwd(), 'artisan'))
    ? process.cwd()
    : path.resolve(process.cwd(), '..');

  const options = { cwd: root, stdio: 'inherit' as const };

  execSync('php artisan migrate:fresh --seed --force', options);
  execSync('php artisan db:seed --class=E2eSeeder --force', options);
}
