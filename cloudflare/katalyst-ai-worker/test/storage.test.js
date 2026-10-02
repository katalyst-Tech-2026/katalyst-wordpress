import assert from "node:assert/strict";
import test from "node:test";

import worker from "../src/index.js";

const secret = "test-secret-that-is-at-least-thirty-two-characters";
const pdf = new TextEncoder().encode("%PDF-1.7\n%test\n");

function fakeDatabase() {
  const documents = new Map();
  const enquiries = [];
  const aiUsage = [];

  return {
    documents,
    enquiries,
    aiUsage,
    prepare(sql) {
      return {
        bind(...values) {
          return {
            async first() {
              assert.match(sql, /FROM client_documents/);
              return documents.get(`${values[0]}:${values[1]}`) || null;
            },
            async run() {
              if (sql.includes("INSERT INTO client_documents")) {
                const key = `${values[0]}:${values[1]}`;
                const existing = documents.get(key);
                documents.set(key, {
                  object_key: values[2],
                  filename: values[3],
                  mime_type: values[4],
                  file_size: values[5],
                  sha256: values[6],
                  created_at: existing?.created_at || values[7],
                  updated_at: values[8],
                });
              } else if (sql.includes("DELETE FROM client_documents")) {
                documents.delete(`${values[0]}:${values[1]}`);
              } else if (sql.includes("INSERT INTO enquiry_events")) {
                enquiries.push(values);
              } else if (sql.includes("INSERT INTO ai_usage")) {
                aiUsage.push(values);
              }

              return { success: true };
            },
          };
        },
      };
    },
  };
}

function fakeBucket() {
  const objects = new Map();

  return {
    objects,
    async put(key, body) {
      objects.set(key, new Uint8Array(body));
    },
    async get(key) {
      const body = objects.get(key);
      return body ? { body, size: body.byteLength } : null;
    },
    async head(key) {
      const body = objects.get(key);
      return body ? { size: body.byteLength } : null;
    },
    async delete(key) {
      objects.delete(key);
    },
  };
}

function environment() {
  return {
    AI: { run: async () => ({ response: "<p>Draft</p>", usage: { total_tokens: 9 } }) },
    DB: fakeDatabase(),
    DOCUMENTS: fakeBucket(),
    WORDPRESS_SHARED_SECRET: secret,
  };
}

function request(path, { method = "GET", body, headers = {}, token = secret } = {}) {
  return new Request(`https://ai.example.test${path}`, {
    method,
    body,
    headers: {
      authorization: `Bearer ${token}`,
      "x-katalyst-site": "wp.katalyst.tech",
      ...headers,
    },
  });
}

function putPdf(env, clientId = 7, body = pdf, filename = "proposal.pdf") {
  return worker.fetch(
    request(`/v1/documents/${clientId}?filename=${encodeURIComponent(filename)}`, {
      method: "PUT",
      body,
      headers: { "content-type": "application/pdf" },
    }),
    env,
  );
}

test("document routes require authentication", async () => {
  const response = await worker.fetch(
    request("/v1/documents/7", { token: "wrong-secret-that-is-long-enough-to-check" }),
    environment(),
  );

  assert.equal(response.status, 401);
});

test("documents are stored in R2 with a D1 record and can be read back", async () => {
  const env = environment();
  const stored = await putPdf(env);
  const result = await stored.json();

  assert.equal(stored.status, 201);
  assert.equal(result.document.filename, "proposal.pdf");
  assert.equal(result.document.fileSize, pdf.byteLength);
  assert.match(result.document.sha256, /^[a-f0-9]{64}$/);
  assert.equal(env.DOCUMENTS.objects.size, 1);
  assert.match([...env.DOCUMENTS.objects.keys()][0], /^client-documents\/wp\.katalyst\.tech\/7\/.+\.pdf$/);

  const read = await worker.fetch(request("/v1/documents/7"), env);

  assert.equal(read.status, 200);
  assert.equal(read.headers.get("content-type"), "application/pdf");
  assert.deepEqual(new Uint8Array(await read.arrayBuffer()), pdf);
});

test("replacing a document removes the previous R2 object", async () => {
  const env = environment();

  await putPdf(env);
  const replaced = await putPdf(env, 7, pdf, "updated.pdf");

  assert.equal(replaced.status, 200);
  assert.equal(env.DOCUMENTS.objects.size, 1);
  assert.equal(env.DB.documents.get("wp.katalyst.tech:7").filename, "updated.pdf");
});

test("documents are isolated by site", async () => {
  const env = environment();

  await putPdf(env);
  const other = await worker.fetch(
    request("/v1/documents/7", { headers: { "x-katalyst-site": "localhost:8080" } }),
    env,
  );

  assert.equal(other.status, 404);
});

test("document uploads reject non-PDF content and unsafe names", async () => {
  const env = environment();

  assert.equal((await putPdf(env, 7, new TextEncoder().encode("hello"))).status, 422);
  assert.equal((await putPdf(env, 7, pdf, "../evil.pdf")).status, 422);
  assert.equal((await putPdf(env, 7, pdf, "proposal.exe")).status, 422);
  assert.equal(env.DOCUMENTS.objects.size, 0);
});

test("document routes require a valid site header", async () => {
  const response = await worker.fetch(
    request("/v1/documents/7", { headers: { "x-katalyst-site": "bad site/" } }),
    environment(),
  );

  assert.equal(response.status, 422);
});

test("deleting a document removes the R2 object and D1 record", async () => {
  const env = environment();

  await putPdf(env);
  const deleted = await worker.fetch(request("/v1/documents/7", { method: "DELETE" }), env);

  assert.deepEqual(await deleted.json(), { deleted: true });
  assert.equal(env.DOCUMENTS.objects.size, 0);
  assert.equal(env.DB.documents.size, 0);
});

test("enquiry events are recorded without personal data", async () => {
  const env = environment();
  const response = await worker.fetch(
    request("/v1/events/enquiry", {
      method: "POST",
      headers: { "content-type": "application/json" },
      body: JSON.stringify({
        enquiryId: 42,
        service: "web-development",
        budget: "15k-30k",
        timeline: "3-6-months",
        sourcePath: "/contact/",
      }),
    }),
    env,
  );

  assert.equal(response.status, 201);
  assert.deepEqual(env.DB.enquiries[0].slice(0, 6), [
    "wp.katalyst.tech",
    42,
    "web-development",
    "15k-30k",
    "3-6-months",
    "/contact/",
  ]);
});

test("enquiry events reject invalid values", async () => {
  const response = await worker.fetch(
    request("/v1/events/enquiry", {
      method: "POST",
      body: JSON.stringify({ enquiryId: 1, service: "Bad Value", budget: "a", timeline: "b" }),
    }),
    environment(),
  );

  assert.equal(response.status, 422);
});

test("AI requests record usage in D1", async () => {
  const env = environment();
  const pending = [];
  const response = await worker.fetch(
    request("/v1/write", {
      method: "POST",
      body: JSON.stringify({ action: "draft", title: "Scaling WordPress" }),
    }),
    env,
    { waitUntil: (promise) => pending.push(promise) },
  );

  await Promise.all(pending);

  assert.equal(response.status, 200);
  assert.equal(env.DB.aiUsage.length, 1);
  assert.equal(env.DB.aiUsage[0][1], "draft");
  assert.equal(env.DB.aiUsage[0][3], 1);
  assert.equal(env.DB.aiUsage[0][7], 9);
});

test("health reports storage bindings", async () => {
  const response = await worker.fetch(
    new Request("https://ai.example.test/health"),
    environment(),
  );

  assert.deepEqual((await response.json()).storage, { database: true, documents: true });
});
