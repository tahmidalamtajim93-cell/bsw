-- Barakah Sports & Welfare (BSW) - PostgreSQL schema. Safe to run more than once.
CREATE SCHEMA IF NOT EXISTS bsw;
SET search_path TO bsw;

CREATE TABLE IF NOT EXISTS administrators (
  id SERIAL PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role VARCHAR(20) NOT NULL DEFAULT 'editor' CHECK (role IN ('superadmin','editor','finance')),
  is_active BOOLEAN NOT NULL DEFAULT TRUE,
  created_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

-- Uploaded images/documents are stored in the database so they survive redeploys.
CREATE TABLE IF NOT EXISTS files (
  id SERIAL PRIMARY KEY,
  name VARCHAR(200) NOT NULL,
  mime VARCHAR(100) NOT NULL,
  size INTEGER NOT NULL,
  is_public BOOLEAN NOT NULL DEFAULT FALSE,
  data BYTEA NOT NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE IF NOT EXISTS members (
  id SERIAL PRIMARY KEY,
  membership_no VARCHAR(30) UNIQUE,
  name VARCHAR(120) NOT NULL,
  father_name VARCHAR(120),
  phone VARCHAR(20) NOT NULL,
  email VARCHAR(190) UNIQUE,
  password_hash VARCHAR(255),
  address TEXT,
  date_of_birth DATE,
  blood_group VARCHAR(5),
  position VARCHAR(80),
  photo_id INTEGER REFERENCES files(id) ON DELETE SET NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending','active','inactive','rejected')),
  verify_token VARCHAR(40) NOT NULL UNIQUE DEFAULT replace(gen_random_uuid()::text,'-',''),
  joined_on DATE DEFAULT CURRENT_DATE,
  created_at TIMESTAMPTZ NOT NULL DEFAULT now()
);
CREATE INDEX IF NOT EXISTS members_status_idx ON members(status);

CREATE TABLE IF NOT EXISTS member_documents (
  id SERIAL PRIMARY KEY,
  member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE CASCADE,
  title VARCHAR(160) NOT NULL,
  file_id INTEGER REFERENCES files(id) ON DELETE SET NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE IF NOT EXISTS sports_categories (
  id SERIAL PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  description TEXT
);

CREATE TABLE IF NOT EXISTS tournaments (
  id SERIAL PRIMARY KEY,
  name VARCHAR(160) NOT NULL,
  category_id INTEGER REFERENCES sports_categories(id) ON DELETE SET NULL,
  venue VARCHAR(160),
  start_date DATE,
  end_date DATE,
  win_points SMALLINT NOT NULL DEFAULT 3,
  draw_points SMALLINT NOT NULL DEFAULT 1,
  status VARCHAR(20) NOT NULL DEFAULT 'upcoming' CHECK (status IN ('upcoming','ongoing','completed','cancelled')),
  description TEXT
);

CREATE TABLE IF NOT EXISTS teams (
  id SERIAL PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  category_id INTEGER REFERENCES sports_categories(id) ON DELETE SET NULL,
  captain VARCHAR(120),
  logo_id INTEGER REFERENCES files(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS players (
  id SERIAL PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  team_id INTEGER REFERENCES teams(id) ON DELETE SET NULL,
  member_id INTEGER REFERENCES members(id) ON DELETE SET NULL,
  jersey_no SMALLINT,
  playing_role VARCHAR(60)
);

CREATE TABLE IF NOT EXISTS matches (
  id SERIAL PRIMARY KEY,
  tournament_id INTEGER NOT NULL REFERENCES tournaments(id) ON DELETE CASCADE,
  home_team_id INTEGER NOT NULL REFERENCES teams(id) ON DELETE RESTRICT,
  away_team_id INTEGER NOT NULL REFERENCES teams(id) ON DELETE RESTRICT,
  match_at TIMESTAMP,
  venue VARCHAR(160),
  home_score INTEGER CHECK (home_score >= 0),
  away_score INTEGER CHECK (away_score >= 0),
  status VARCHAR(20) NOT NULL DEFAULT 'scheduled' CHECK (status IN ('scheduled','completed','cancelled')),
  CHECK (home_team_id <> away_team_id)
);
CREATE INDEX IF NOT EXISTS matches_tournament_idx ON matches(tournament_id);

CREATE TABLE IF NOT EXISTS events (
  id SERIAL PRIMARY KEY,
  title VARCHAR(180) NOT NULL,
  event_date TIMESTAMP NOT NULL,
  location VARCHAR(180),
  description TEXT,
  status VARCHAR(20) NOT NULL DEFAULT 'upcoming' CHECK (status IN ('upcoming','ongoing','completed','cancelled')),
  registration_open BOOLEAN NOT NULL DEFAULT FALSE,
  cover_id INTEGER REFERENCES files(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS event_registrations (
  id SERIAL PRIMARY KEY,
  event_id INTEGER NOT NULL REFERENCES events(id) ON DELETE CASCADE,
  name VARCHAR(120) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  note TEXT,
  status VARCHAR(20) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending','confirmed','cancelled')),
  created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  UNIQUE (event_id, phone)
);

CREATE TABLE IF NOT EXISTS notices (
  id SERIAL PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  body TEXT NOT NULL,
  is_featured BOOLEAN NOT NULL DEFAULT FALSE,
  is_published BOOLEAN NOT NULL DEFAULT TRUE,
  published_on DATE NOT NULL DEFAULT CURRENT_DATE,
  image_id INTEGER REFERENCES files(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS donations (
  id SERIAL PRIMARY KEY,
  receipt_no VARCHAR(30) UNIQUE,
  donor_name VARCHAR(160) NOT NULL,
  donor_phone VARCHAR(20),
  donor_address TEXT,
  category VARCHAR(40) NOT NULL DEFAULT 'General',
  amount NUMERIC(14,2) NOT NULL CHECK (amount > 0),
  method VARCHAR(30) NOT NULL DEFAULT 'Cash',
  reference VARCHAR(100),
  donated_on DATE NOT NULL DEFAULT CURRENT_DATE,
  status VARCHAR(20) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending','verified','rejected')),
  note TEXT
);
CREATE INDEX IF NOT EXISTS donations_date_idx ON donations(donated_on);

CREATE TABLE IF NOT EXISTS income (
  id SERIAL PRIMARY KEY,
  category VARCHAR(60) NOT NULL,
  description TEXT,
  amount NUMERIC(14,2) NOT NULL CHECK (amount > 0),
  txn_date DATE NOT NULL DEFAULT CURRENT_DATE,
  voucher_id INTEGER REFERENCES files(id) ON DELETE SET NULL
);
CREATE INDEX IF NOT EXISTS income_date_idx ON income(txn_date);

CREATE TABLE IF NOT EXISTS expenses (
  id SERIAL PRIMARY KEY,
  category VARCHAR(60) NOT NULL,
  description TEXT,
  amount NUMERIC(14,2) NOT NULL CHECK (amount > 0),
  txn_date DATE NOT NULL DEFAULT CURRENT_DATE,
  voucher_id INTEGER REFERENCES files(id) ON DELETE SET NULL
);
CREATE INDEX IF NOT EXISTS expenses_date_idx ON expenses(txn_date);

CREATE TABLE IF NOT EXISTS welfare_projects (
  id SERIAL PRIMARY KEY,
  title VARCHAR(180) NOT NULL,
  kind VARCHAR(40) NOT NULL DEFAULT 'Social welfare',
  description TEXT,
  progress SMALLINT NOT NULL DEFAULT 0 CHECK (progress BETWEEN 0 AND 100),
  status VARCHAR(20) NOT NULL DEFAULT 'upcoming' CHECK (status IN ('upcoming','ongoing','completed','cancelled')),
  start_date DATE,
  activity_report TEXT,
  report_file_id INTEGER REFERENCES files(id) ON DELETE SET NULL,
  is_published BOOLEAN NOT NULL DEFAULT FALSE
);

-- Private: never shown on the public site.
CREATE TABLE IF NOT EXISTS beneficiaries (
  id SERIAL PRIMARY KEY,
  project_id INTEGER REFERENCES welfare_projects(id) ON DELETE SET NULL,
  name VARCHAR(120) NOT NULL,
  phone VARCHAR(20),
  address TEXT,
  assistance TEXT,
  amount NUMERIC(14,2) CHECK (amount >= 0),
  given_on DATE,
  consent BOOLEAN NOT NULL DEFAULT FALSE
);

CREATE TABLE IF NOT EXISTS gallery (
  id SERIAL PRIMARY KEY,
  title VARCHAR(180) NOT NULL,
  album VARCHAR(120),
  event_id INTEGER REFERENCES events(id) ON DELETE SET NULL,
  image_id INTEGER REFERENCES files(id) ON DELETE SET NULL,
  video_url VARCHAR(400),
  is_published BOOLEAN NOT NULL DEFAULT TRUE,
  created_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE IF NOT EXISTS documents (
  id SERIAL PRIMARY KEY,
  title VARCHAR(180) NOT NULL,
  file_id INTEGER REFERENCES files(id) ON DELETE SET NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE IF NOT EXISTS activity_logs (
  id SERIAL PRIMARY KEY,
  admin_id INTEGER REFERENCES administrators(id) ON DELETE SET NULL,
  action VARCHAR(40) NOT NULL,
  details VARCHAR(300),
  ip VARCHAR(60),
  created_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE IF NOT EXISTS login_attempts (
  id SERIAL PRIMARY KEY,
  identifier VARCHAR(190) NOT NULL,
  ip VARCHAR(60) NOT NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT now()
);
CREATE INDEX IF NOT EXISTS login_attempts_idx ON login_attempts(identifier, created_at);

CREATE TABLE IF NOT EXISTS website_settings (
  key VARCHAR(60) PRIMARY KEY,
  value TEXT NOT NULL DEFAULT ''
);
INSERT INTO website_settings(key,value) VALUES
 ('public_launched','0'),
 ('launch_date','2027-03-10T00:00'),
 ('announcement_en','Official launch on Eid-ul-Fitr, In sha Allah.'),
 ('announcement_bn','ঈদুল ফিতরে আনুষ্ঠানিক উদ্বোধন, ইনশাআল্লাহ।'),
 ('about_en','Barakah Sports & Welfare is a community organization in Bir Ujjali, Kapasia, Gazipur, working for sports, youth development and social welfare.'),
 ('about_bn','বারাকাহ স্পোর্টস অ্যান্ড ওয়েলফেয়ার গাজীপুরের কাপাসিয়ার বীর উজলীর একটি সামাজিক সংগঠন, যা খেলাধুলা, যুব উন্নয়ন ও সমাজকল্যাণে কাজ করে।'),
 ('contact_phone',''),
 ('contact_email','')
ON CONFLICT (key) DO NOTHING;

CREATE TABLE IF NOT EXISTS backups (
  id SERIAL PRIMARY KEY,
  kind VARCHAR(10) NOT NULL DEFAULT 'manual',
  size INTEGER NOT NULL,
  data BYTEA NOT NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE IF NOT EXISTS attendance (
  id SERIAL PRIMARY KEY,
  event_id INTEGER NOT NULL REFERENCES events(id) ON DELETE CASCADE,
  member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE CASCADE,
  marked_by INTEGER REFERENCES administrators(id) ON DELETE SET NULL,
  marked_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  UNIQUE (event_id, member_id)
);

ALTER TABLE members ADD COLUMN IF NOT EXISTS username VARCHAR(40);
CREATE UNIQUE INDEX IF NOT EXISTS members_username_uq ON members (lower(username));
