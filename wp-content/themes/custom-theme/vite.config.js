import tailwindcss from "@tailwindcss/vite";
import { defineConfig } from "vite";

export default defineConfig(({ command }) => ({
  base: command === "serve" ? "/" : "./",
  plugins: [tailwindcss()],
  server: {
    host: "0.0.0.0",
    port: 5173,
    strictPort: true,
    cors: {
      origin: [
        "http://localhost:8080",
        "http://katalyst-wordpress.local",
        "https://katalyst-wordpress.local",
      ],
    },
  },
  build: {
    outDir: "dist",
    emptyOutDir: true,
    manifest: true,
    rollupOptions: {
      input: {
        app: "src/js/app.js",
        editor: "src/css/editor.css",
      },
    },
  },
}));
