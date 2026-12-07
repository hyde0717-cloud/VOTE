-- =====================================================================
-- 投票系統資料庫結構
-- 適用：MariaDB 10.6+ / InnoDB / utf8mb4
-- 說明文件：docs/03-資料庫設計.md
-- =====================================================================

CREATE DATABASE IF NOT EXISTS vote_system
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE vote_system;

SET time_zone = '+08:00';

-- ---------------------------------------------------------------------
-- 1. users 會員（含管理者）
-- ---------------------------------------------------------------------
CREATE TABLE users (
  id             INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  username       VARCHAR(20)      NOT NULL COMMENT '登入帳號，英數底線 4-20 字',
  email          VARCHAR(191)     NOT NULL COMMENT 'Email',
  password_hash  VARCHAR(255)     NOT NULL COMMENT 'password_hash() 結果',
  display_name   VARCHAR(50)      NOT NULL COMMENT '暱稱',
  role           ENUM('member','admin') NOT NULL DEFAULT 'member' COMMENT '角色',
  status         ENUM('active','disabled') NOT NULL DEFAULT 'active' COMMENT '帳號狀態',
  last_login_at  DATETIME         NULL     COMMENT '最後登入時間',
  created_at     DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_users_username (username),
  UNIQUE KEY uk_users_email (email),
  KEY idx_users_role_status (role, status)
) ENGINE=InnoDB COMMENT='會員與管理者';

-- ---------------------------------------------------------------------
-- 2. polls 投票主題
-- ---------------------------------------------------------------------
CREATE TABLE polls (
  id                 INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  title              VARCHAR(150)  NOT NULL COMMENT '投票標題',
  description        TEXT          NULL     COMMENT '投票說明',
  cover_image        VARCHAR(255)  NULL     COMMENT '封面圖路徑（相對 uploads/）',
  vote_mode          ENUM('guest','member') NOT NULL DEFAULT 'guest'
                     COMMENT 'guest=免登入可投；member=需登入會員',
  choice_type        ENUM('single','multiple') NOT NULL DEFAULT 'single' COMMENT '單選/複選',
  max_choices        TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '複選時最多可選數，單選固定為 1',
  result_visibility  ENUM('always','after_vote','after_end','admin_only')
                     NOT NULL DEFAULT 'after_vote' COMMENT '結果公開方式',
  guest_ip_limit     SMALLINT UNSIGNED NOT NULL DEFAULT 3
                     COMMENT '免登入投票同 IP 最多票數，0=不限制',
  status             ENUM('draft','published','unpublished') NOT NULL DEFAULT 'draft'
                     COMMENT '草稿/上架/下架',
  start_at           DATETIME      NOT NULL COMMENT '投票開始時間',
  end_at             DATETIME      NOT NULL COMMENT '投票結束時間',
  voter_count        INT UNSIGNED  NOT NULL DEFAULT 0 COMMENT '參與人數快取',
  published_at       DATETIME      NULL     COMMENT '最近一次上架時間',
  created_by         INT UNSIGNED  NOT NULL COMMENT '建立者 users.id',
  updated_by         INT UNSIGNED  NULL     COMMENT '最後修改者 users.id',
  created_at         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at         DATETIME      NULL     COMMENT '軟刪除時間',
  PRIMARY KEY (id),
  KEY idx_polls_list (status, deleted_at, start_at, end_at),
  KEY idx_polls_created_by (created_by),
  CONSTRAINT fk_polls_created_by FOREIGN KEY (created_by) REFERENCES users (id),
  CONSTRAINT fk_polls_updated_by FOREIGN KEY (updated_by) REFERENCES users (id),
  CONSTRAINT chk_polls_time    CHECK (end_at > start_at),
  CONSTRAINT chk_polls_choices CHECK (max_choices >= 1 AND (choice_type = 'multiple' OR max_choices = 1))
) ENGINE=InnoDB COMMENT='投票主題';

-- ---------------------------------------------------------------------
-- 3. poll_options 投票選項
-- ---------------------------------------------------------------------
CREATE TABLE poll_options (
  id           INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  poll_id      INT UNSIGNED  NOT NULL,
  label        VARCHAR(100)  NOT NULL COMMENT '選項文字',
  description  VARCHAR(255)  NULL     COMMENT '選項補充說明',
  image        VARCHAR(255)  NULL     COMMENT '選項圖片路徑',
  sort_order   SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '顯示順序，小的在前',
  vote_count   INT UNSIGNED  NOT NULL DEFAULT 0 COMMENT '得票數快取',
  created_at   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_options_poll (poll_id, sort_order),
  CONSTRAINT fk_options_poll FOREIGN KEY (poll_id) REFERENCES polls (id) ON DELETE CASCADE
) ENGINE=InnoDB COMMENT='投票選項';

-- ---------------------------------------------------------------------
-- 4. votes 投票紀錄（一人一筆，代表一次投票行為）
-- ---------------------------------------------------------------------
CREATE TABLE votes (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  poll_id      INT UNSIGNED    NOT NULL,
  user_id      INT UNSIGNED    NULL     COMMENT '登入會員投票時填入；訪客為 NULL',
  voter_token  CHAR(64)        NULL     COMMENT '免登入投票的 Cookie 憑證；會員限定投票為 NULL',
  ip_address   VARBINARY(16)   NOT NULL COMMENT 'inet_pton() 結果，支援 IPv4/IPv6',
  user_agent   VARCHAR(255)    NULL     COMMENT '瀏覽器 UA（截斷 255 字）',
  created_at   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_votes_poll_user  (poll_id, user_id),      -- 會員一人一票（NULL 不受限）
  UNIQUE KEY uk_votes_poll_token (poll_id, voter_token),  -- 同一瀏覽器一票（NULL 不受限）
  KEY idx_votes_poll_ip (poll_id, ip_address),            -- 同 IP 次數檢查
  KEY idx_votes_user (user_id, created_at),               -- 我的投票紀錄
  KEY idx_votes_poll_time (poll_id, created_at),          -- 後台每日統計
  CONSTRAINT fk_votes_poll FOREIGN KEY (poll_id) REFERENCES polls (id) ON DELETE CASCADE,
  CONSTRAINT fk_votes_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT chk_votes_identity CHECK (user_id IS NOT NULL OR voter_token IS NOT NULL)
) ENGINE=InnoDB COMMENT='投票紀錄（投票者）';

-- ---------------------------------------------------------------------
-- 5. vote_items 投票明細（每個被選的選項一筆，支援複選）
-- ---------------------------------------------------------------------
CREATE TABLE vote_items (
  id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  vote_id    BIGINT UNSIGNED NOT NULL,
  poll_id    INT UNSIGNED    NOT NULL COMMENT '冗餘欄位，方便統計',
  option_id  INT UNSIGNED    NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_items_vote_option (vote_id, option_id),
  KEY idx_items_poll_option (poll_id, option_id),
  CONSTRAINT fk_items_vote   FOREIGN KEY (vote_id)   REFERENCES votes (id)        ON DELETE CASCADE,
  CONSTRAINT fk_items_poll   FOREIGN KEY (poll_id)   REFERENCES polls (id)        ON DELETE CASCADE,
  CONSTRAINT fk_items_option FOREIGN KEY (option_id) REFERENCES poll_options (id) ON DELETE RESTRICT
) ENGINE=InnoDB COMMENT='投票明細';

-- ---------------------------------------------------------------------
-- 6. login_attempts 登入嘗試（防暴力破解）
-- ---------------------------------------------------------------------
CREATE TABLE login_attempts (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  identifier  VARCHAR(191)    NOT NULL COMMENT '輸入的帳號或 Email',
  ip_address  VARBINARY(16)   NOT NULL,
  is_success  TINYINT(1)      NOT NULL DEFAULT 0,
  created_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_attempts_identifier (identifier, created_at),
  KEY idx_attempts_ip (ip_address, created_at)
) ENGINE=InnoDB COMMENT='登入嘗試紀錄';

-- ---------------------------------------------------------------------
-- 7. admin_logs 後台操作紀錄
-- ---------------------------------------------------------------------
CREATE TABLE admin_logs (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  admin_id     INT UNSIGNED    NOT NULL,
  action       VARCHAR(30)     NOT NULL COMMENT 'poll.create / poll.update / poll.publish / poll.unpublish / poll.delete / user.disable / user.role ...',
  target_type  VARCHAR(20)     NOT NULL COMMENT 'poll / option / user',
  target_id    INT UNSIGNED    NOT NULL,
  detail       JSON            NULL     COMMENT '變更前後內容',
  ip_address   VARBINARY(16)   NOT NULL,
  created_at   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_logs_target (target_type, target_id),
  KEY idx_logs_admin (admin_id, created_at),
  CONSTRAINT fk_logs_admin FOREIGN KEY (admin_id) REFERENCES users (id)
) ENGINE=InnoDB COMMENT='後台操作紀錄';

-- =====================================================================
-- 建立第一位管理者：
--   1. 先到前台 register.php 註冊帳號
--   2. 執行下列 SQL（將 your_username 換成剛註冊的帳號）
-- =====================================================================
-- UPDATE users SET role = 'admin' WHERE username = 'your_username';
