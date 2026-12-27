import { cp, mkdir } from 'node:fs/promises';

const publicDirectory = new URL('../public/', import.meta.url);
const outputDirectory = new URL('../dist/', import.meta.url);
const assets = ['build', 'css', 'images', 'js', 'favicon.ico', 'robots.txt'];

await mkdir(outputDirectory, { recursive: true });
for (const asset of assets) {
    await cp(new URL(asset, publicDirectory), new URL(asset, outputDirectory), { recursive: true });
}
