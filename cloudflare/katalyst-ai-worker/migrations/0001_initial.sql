-- Private client PDF records. The PDF body lives in R2 under object_key.
CREATE TABLE client_documents (
  site TEXT NOT NULL,
  client_id INTEGER NOT NULL,
  object_key TEXT NOT NULL,
  filename TEXT NOT NULL,
  mime_type TEXT NOT NULL,
  file_size INTEGER NOT NULL,
  sha256 TEXT NOT NULL,
  created_at TEXT NOT NULL,
  updated_at TEXT NOT NULL,
  PRIMARY KEY (site, client_id)
);

-- Enquiry activity without personal data (no names, emails, or messages).
CREATE TABLE enquiry_events (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  site TEXT NOT NULL,
  enquiry_id INTEGER NOT NULL,
  service TEXT NOT NULL,
  budget TEXT NOT NULL,
  timeline TEXT NOT NULL,
  source_path TEXT NOT NULL,
  created_at TEXT NOT NULL
);

CREATE INDEX enquiry_events_site_created ON enquiry_events (site, created_at);

-- Workers AI usage. Prompts and generated text are never stored.
CREATE TABLE ai_usage (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  request_id TEXT NOT NULL,
  action TEXT NOT NULL,
  model TEXT NOT NULL,
  success INTEGER NOT NULL,
  duration_ms INTEGER NOT NULL,
  prompt_tokens INTEGER,
  completion_tokens INTEGER,
  total_tokens INTEGER,
  created_at TEXT NOT NULL
);

CREATE INDEX ai_usage_created ON ai_usage (created_at);
