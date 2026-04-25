-- ============================================================
-- Social Media & Email Manager — Full Database Schema
-- Version: 1.0 | Milestone 1: Facebook Only
-- Engine: MySQL 8.0+
-- ============================================================

CREATE DATABASE IF NOT EXISTS social_manager
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE social_manager;

-- ============================================================
-- TABLE: users
-- The single admin user. Laravel's standard users table.
-- ============================================================
CREATE TABLE users (
    id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name              VARCHAR(255)         NOT NULL,
    email             VARCHAR(255)         NOT NULL UNIQUE,
    password          VARCHAR(255)         NOT NULL,
    remember_token    VARCHAR(100)         NULL,
    email_verified_at TIMESTAMP            NULL,
    created_at        TIMESTAMP            NULL DEFAULT NULL,
    updated_at        TIMESTAMP            NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: features
-- Feature flag system. Controls which platforms/features are enabled.
-- Seeded once. Toggled via the settings page.
-- ============================================================
CREATE TABLE features (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `key`       VARCHAR(100)    NOT NULL UNIQUE COMMENT 'Machine-readable key, e.g. facebook_feed',
    platform    VARCHAR(50)     NOT NULL        COMMENT 'Platform group: facebook, instagram, email, etc.',
    name        VARCHAR(255)    NOT NULL        COMMENT 'Human-readable name shown in settings',
    description TEXT            NULL,
    is_enabled  TINYINT(1)      NOT NULL DEFAULT 0,
    created_at  TIMESTAMP       NULL DEFAULT NULL,
    updated_at  TIMESTAMP       NULL DEFAULT NULL,
    INDEX idx_platform (platform)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed data: FB features enabled, everything else disabled
INSERT INTO features (`key`, platform, name, description, is_enabled) VALUES
    ('facebook_feed',      'facebook',  'Facebook Feed',       'Receive and view posts on your Facebook page', 1),
    ('facebook_stats',     'facebook',  'Facebook Stats',      'Track likes, comments, shares counts per post', 1),
    ('facebook_comments',  'facebook',  'Facebook Comments',   'View, reply to, and react to comments', 1),
    ('facebook_publish',   'facebook',  'Facebook Publish',    'Create and schedule new posts on Facebook', 1),
    ('facebook_mentions',  'facebook',  'Facebook Mentions',   'Track when others mention or tag your page', 1),
    ('facebook_campaigns', 'facebook',  'Facebook Campaigns',  'View and monitor ad campaign performance', 1),
    ('instagram_feed',     'instagram', 'Instagram Feed',      'Receive and view Instagram posts', 0),
    ('instagram_comments', 'instagram', 'Instagram Comments',  'View and reply to Instagram comments', 0),
    ('instagram_publish',  'instagram', 'Instagram Publish',   'Publish photos/reels to Instagram', 0),
    ('instagram_mentions', 'instagram', 'Instagram Mentions',  'Track Instagram mentions and tags', 0),
    ('twitter_feed',       'twitter',   'Twitter/X Feed',      'View Twitter mentions and replies', 0),
    ('twitter_publish',    'twitter',   'Twitter/X Publish',   'Publish tweets and threads', 0),
    ('linkedin_feed',      'linkedin',  'LinkedIn Feed',       'View LinkedIn page activity', 0),
    ('linkedin_publish',   'linkedin',  'LinkedIn Publish',    'Publish to LinkedIn page', 0),
    ('email_inbox',        'email',     'Email Inbox',         'View and manage Gmail/Outlook inbox', 0),
    ('email_send',         'email',     'Email Send',          'Send and reply to emails', 0);

-- ============================================================
-- TABLE: clients
-- People who interact with the page (commenters, mentioners).
-- NOT system users — they cannot log in.
-- Auto-created when comments/mentions arrive from N8N.
-- Created BEFORE fb_comments/fb_mentions because they FK to it.
-- ============================================================
CREATE TABLE clients (
    id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    platform            ENUM('facebook','instagram','twitter','email') NOT NULL DEFAULT 'facebook',
    fb_user_id          VARCHAR(100)    NULL UNIQUE COMMENT 'Facebook user ID — unique per client',
    name                VARCHAR(255)    NOT NULL,
    profile_picture     VARCHAR(500)    NULL COMMENT 'Profile picture URL (may expire)',
    profile_url         VARCHAR(500)    NULL COMMENT 'Link to their Facebook profile',
    notes               TEXT            NULL COMMENT 'Admin private notes, never shown to client',
    tags                JSON            NULL COMMENT 'Array of string tags: ["vip","complaint","regular"]',
    is_blocked          TINYINT(1)      NOT NULL DEFAULT 0 COMMENT 'Admin flagged — content highlighted red in UI',
    first_seen_at       TIMESTAMP       NULL COMMENT 'When they first interacted with the page',
    last_interaction_at TIMESTAMP       NULL COMMENT 'Most recent interaction timestamp',
    total_interactions  INT UNSIGNED    NOT NULL DEFAULT 0 COMMENT 'Total count across all interaction types',
    created_at          TIMESTAMP       NULL DEFAULT NULL,
    updated_at          TIMESTAMP       NULL DEFAULT NULL,
    INDEX idx_fb_user_id (fb_user_id),
    INDEX idx_platform (platform),
    INDEX idx_is_blocked (is_blocked),
    INDEX idx_last_interaction (last_interaction_at DESC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: fb_posts
-- All Facebook posts — both inbound (received via webhook)
-- and outbound (published by admin from the dashboard).
-- ============================================================
CREATE TABLE fb_posts (
    id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    fb_post_id          VARCHAR(100)    NULL UNIQUE COMMENT 'Facebook post ID (format: pageId_postId). NULL until published.',
    page_id             VARCHAR(100)    NOT NULL    COMMENT 'The page this post belongs to',
    source              ENUM('page','visitor') NOT NULL DEFAULT 'page' COMMENT 'page=we posted it, visitor=someone else posted on our wall',
    direction           ENUM('inbound','outbound') NOT NULL DEFAULT 'inbound' COMMENT 'inbound=from FB webhook, outbound=we created via dashboard',
    message             TEXT            NULL        COMMENT 'Main text content of the post',
    story               VARCHAR(500)    NULL        COMMENT 'FB story text (e.g. profile picture update notification)',
    permalink_url       VARCHAR(500)    NULL        COMMENT 'Direct URL to view the post on Facebook',
    status              ENUM('draft','queued','published','scheduled','failed','deleted') NOT NULL DEFAULT 'draft',
    post_type           ENUM('text','photo','video','link','carousel') NOT NULL DEFAULT 'text',
    scheduled_at        TIMESTAMP       NULL        COMMENT 'Future publish time if this is a scheduled post',
    published_at        TIMESTAMP       NULL        COMMENT 'Actual time it was published on Facebook',
    media_urls          JSON            NULL        COMMENT 'Array of media URLs: ["https://...","https://..."]',
    link_url            VARCHAR(500)    NULL        COMMENT 'Attached link URL for post_type=link',
    likes_count         INT UNSIGNED    NOT NULL DEFAULT 0,
    comments_count      INT UNSIGNED    NOT NULL DEFAULT 0,
    shares_count        INT UNSIGNED    NOT NULL DEFAULT 0,
    reactions_count     INT UNSIGNED    NOT NULL DEFAULT 0,
    fb_from_id          VARCHAR(100)    NULL        COMMENT 'FB user ID of original poster (NULL if we posted)',
    fb_from_name        VARCHAR(255)    NULL        COMMENT 'Display name of original poster',
    stats_refreshed_at  TIMESTAMP       NULL        COMMENT 'Last time stats were pulled from Graph API',
    created_at          TIMESTAMP       NULL DEFAULT NULL,
    updated_at          TIMESTAMP       NULL DEFAULT NULL,
    INDEX idx_fb_post_id (fb_post_id),
    INDEX idx_page_id (page_id),
    INDEX idx_status (status),
    INDEX idx_direction (direction),
    INDEX idx_source (source),
    INDEX idx_created_at (created_at DESC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: fb_comments
-- All comments on page posts, including replies to comments.
-- parent_comment_id is NULL for top-level, set for replies.
-- ============================================================
CREATE TABLE fb_comments (
    id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    fb_comment_id     VARCHAR(100)    NOT NULL UNIQUE COMMENT 'Facebook comment ID',
    fb_post_id        VARCHAR(100)    NOT NULL COMMENT 'Parent post FB ID',
    local_post_id     BIGINT UNSIGNED NULL     COMMENT 'FK to fb_posts.id — NULL if post not yet in our DB',
    parent_comment_id VARCHAR(100)    NULL     COMMENT 'FB ID of parent comment. NULL=top-level. Set=this is a reply.',
    message           TEXT            NOT NULL COMMENT 'Comment text content',
    fb_from_id        VARCHAR(100)    NOT NULL COMMENT 'Facebook user ID of commenter',
    fb_from_name      VARCHAR(255)    NOT NULL COMMENT 'Display name of commenter',
    fb_from_picture   VARCHAR(500)    NULL     COMMENT 'Profile picture URL of commenter',
    client_id         BIGINT UNSIGNED NULL     COMMENT 'FK to clients.id — set after client upsert',
    is_replied        TINYINT(1)      NOT NULL DEFAULT 0 COMMENT 'Admin has replied to this comment',
    is_hidden         TINYINT(1)      NOT NULL DEFAULT 0 COMMENT 'Comment is hidden on Facebook',
    created_at        TIMESTAMP       NULL DEFAULT NULL COMMENT 'When comment was posted on FB',
    updated_at        TIMESTAMP       NULL DEFAULT NULL,
    INDEX idx_fb_comment_id (fb_comment_id),
    INDEX idx_fb_post_id (fb_post_id),
    INDEX idx_local_post_id (local_post_id),
    INDEX idx_fb_from_id (fb_from_id),
    INDEX idx_client_id (client_id),
    INDEX idx_created_at (created_at DESC),
    CONSTRAINT fk_comments_post
        FOREIGN KEY (local_post_id) REFERENCES fb_posts(id) ON DELETE SET NULL,
    CONSTRAINT fk_comments_client
        FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: fb_reactions
-- Reactions (like, love, etc.) on posts from users.
-- One reaction per user per post (enforced by unique key).
-- ============================================================
CREATE TABLE fb_reactions (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    fb_post_id      VARCHAR(100)    NOT NULL,
    local_post_id   BIGINT UNSIGNED NULL,
    reaction_type   ENUM('LIKE','LOVE','HAHA','WOW','SAD','ANGRY') NOT NULL,
    fb_from_id      VARCHAR(100)    NOT NULL COMMENT 'FB user who reacted',
    fb_from_name    VARCHAR(255)    NOT NULL,
    client_id       BIGINT UNSIGNED NULL,
    created_at      TIMESTAMP       NULL DEFAULT NULL,
    updated_at      TIMESTAMP       NULL DEFAULT NULL,
    UNIQUE KEY uq_post_user (fb_post_id, fb_from_id) COMMENT 'One reaction per user per post',
    INDEX idx_fb_post_id (fb_post_id),
    INDEX idx_fb_from_id (fb_from_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: fb_mentions
-- Posts or comments from OTHER users that mention/tag your page.
-- ============================================================
CREATE TABLE fb_mentions (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    fb_mention_id   VARCHAR(100)    NOT NULL UNIQUE COMMENT 'FB object ID of the post/comment that mentioned us',
    mention_type    ENUM('post','comment') NOT NULL COMMENT 'Was it a standalone post or a comment that mentioned us',
    message         TEXT            NULL COMMENT 'Text content of the mention',
    permalink_url   VARCHAR(500)    NULL COMMENT 'Link to view the mention on Facebook',
    fb_from_id      VARCHAR(100)    NOT NULL COMMENT 'FB user who mentioned us',
    fb_from_name    VARCHAR(255)    NOT NULL,
    fb_from_picture VARCHAR(500)    NULL,
    client_id       BIGINT UNSIGNED NULL,
    is_read         TINYINT(1)      NOT NULL DEFAULT 0 COMMENT 'Admin has acknowledged this mention',
    created_at      TIMESTAMP       NULL DEFAULT NULL COMMENT 'When the mention was made',
    updated_at      TIMESTAMP       NULL DEFAULT NULL,
    INDEX idx_fb_mention_id (fb_mention_id),
    INDEX idx_fb_from_id (fb_from_id),
    INDEX idx_is_read (is_read),
    INDEX idx_created_at (created_at DESC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: fb_campaigns
-- Facebook ad campaigns from the Marketing API.
-- Synced hourly via N8N workflow.
-- ============================================================
CREATE TABLE fb_campaigns (
    id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    fb_campaign_id    VARCHAR(100)    NOT NULL UNIQUE COMMENT 'Facebook campaign ID',
    name              VARCHAR(500)    NOT NULL,
    status            ENUM('ACTIVE','PAUSED','DELETED','ARCHIVED','UNKNOWN') NOT NULL DEFAULT 'UNKNOWN',
    objective         VARCHAR(100)    NULL COMMENT 'e.g. LINK_CLICKS, REACH, CONVERSIONS',
    daily_budget      DECIMAL(10,2)   NULL COMMENT 'In dollars (FB returns cents, N8N normalizes)',
    lifetime_budget   DECIMAL(10,2)   NULL COMMENT 'In dollars',
    budget_remaining  DECIMAL(10,2)   NULL COMMENT 'In dollars',
    start_time        TIMESTAMP       NULL,
    stop_time         TIMESTAMP       NULL,
    last_synced_at    TIMESTAMP       NULL COMMENT 'Last time this campaign was synced from API',
    created_at        TIMESTAMP       NULL DEFAULT NULL,
    updated_at        TIMESTAMP       NULL DEFAULT NULL,
    INDEX idx_fb_campaign_id (fb_campaign_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: fb_campaign_insights
-- Insight snapshots for campaigns.
-- A new row is added each sync cycle for historical tracking.
-- ============================================================
CREATE TABLE fb_campaign_insights (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    campaign_id     BIGINT UNSIGNED NOT NULL    COMMENT 'FK to fb_campaigns.id',
    fb_campaign_id  VARCHAR(100)    NOT NULL    COMMENT 'Denormalized for direct querying',
    date_start      DATE            NOT NULL,
    date_stop       DATE            NOT NULL,
    impressions     BIGINT UNSIGNED NOT NULL DEFAULT 0,
    clicks          BIGINT UNSIGNED NOT NULL DEFAULT 0,
    reach           BIGINT UNSIGNED NOT NULL DEFAULT 0,
    spend           DECIMAL(10,2)   NOT NULL DEFAULT 0.00 COMMENT 'In dollars',
    cpc             DECIMAL(10,4)   NULL COMMENT 'Cost per click in dollars',
    cpm             DECIMAL(10,4)   NULL COMMENT 'Cost per 1000 impressions in dollars',
    ctr             DECIMAL(10,4)   NULL COMMENT 'Click-through rate as percentage',
    frequency       DECIMAL(10,4)   NULL COMMENT 'Average times a person saw the ad',
    actions         JSON            NULL COMMENT 'Raw FB actions array (conversions, page likes, etc.)',
    created_at      TIMESTAMP       NULL DEFAULT NULL,
    updated_at      TIMESTAMP       NULL DEFAULT NULL,
    INDEX idx_campaign_id (campaign_id),
    INDEX idx_date_start (date_start),
    CONSTRAINT fk_insights_campaign
        FOREIGN KEY (campaign_id) REFERENCES fb_campaigns(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: client_interactions
-- Every individual interaction a client has with the page.
-- Full chronological history per client.
-- ============================================================
CREATE TABLE client_interactions (
    id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id        BIGINT UNSIGNED NOT NULL,
    interaction_type ENUM('comment','mention','reaction','message') NOT NULL,
    reference_type   VARCHAR(50)     NULL COMMENT 'Table name: fb_comment, fb_mention, fb_reaction',
    reference_id     BIGINT UNSIGNED NULL COMMENT 'ID in the reference table',
    content          TEXT            NULL COMMENT 'Text content of the interaction',
    fb_post_id       VARCHAR(100)    NULL COMMENT 'Which FB post this interaction was on (if applicable)',
    created_at       TIMESTAMP       NULL DEFAULT NULL COMMENT 'When the interaction happened (FB timestamp)',
    INDEX idx_client_id (client_id),
    INDEX idx_interaction_type (interaction_type),
    INDEX idx_created_at (created_at DESC),
    CONSTRAINT fk_interactions_client
        FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: action_logs
-- Every action the admin takes (reply, publish, delete).
-- Used for audit trail and async result matching from N8N.
-- N8N reports back using the action_log ID.
-- ============================================================
CREATE TABLE action_logs (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    action_type     VARCHAR(100)    NOT NULL COMMENT 'e.g. reply_comment, publish_post, delete_post, react_comment',
    platform        VARCHAR(50)     NOT NULL DEFAULT 'facebook',
    status          ENUM('pending','success','failed') NOT NULL DEFAULT 'pending',
    payload         JSON            NULL COMMENT 'Exact data sent to N8N',
    result          JSON            NULL COMMENT 'Data returned from N8N on completion',
    error_message   TEXT            NULL COMMENT 'Error detail if status=failed',
    reference_type  VARCHAR(50)     NULL COMMENT 'fb_post, fb_comment, etc.',
    reference_id    BIGINT UNSIGNED NULL COMMENT 'ID of the record being acted on',
    created_at      TIMESTAMP       NULL DEFAULT NULL,
    updated_at      TIMESTAMP       NULL DEFAULT NULL,
    INDEX idx_action_type (action_type),
    INDEX idx_status (status),
    INDEX idx_reference_type (reference_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: password_reset_tokens (Laravel default)
-- ============================================================
CREATE TABLE password_reset_tokens (
    email      VARCHAR(255) NOT NULL PRIMARY KEY,
    token      VARCHAR(255) NOT NULL,
    created_at TIMESTAMP    NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: sessions (Laravel default — using redis in prod but kept here for reference)
-- ============================================================
CREATE TABLE sessions (
    id             VARCHAR(255)    NOT NULL PRIMARY KEY,
    user_id        BIGINT UNSIGNED NULL,
    ip_address     VARCHAR(45)     NULL,
    user_agent     TEXT            NULL,
    payload        LONGTEXT        NOT NULL,
    last_activity  INT             NOT NULL,
    INDEX idx_user_id (user_id),
    INDEX idx_last_activity (last_activity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: jobs (Laravel queue — using redis in prod, table kept for reference)
-- ============================================================
CREATE TABLE jobs (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    queue        VARCHAR(255)    NOT NULL,
    payload      LONGTEXT        NOT NULL,
    attempts     TINYINT UNSIGNED NOT NULL DEFAULT 0,
    reserved_at  INT UNSIGNED    NULL,
    available_at INT UNSIGNED    NOT NULL,
    created_at   INT UNSIGNED    NOT NULL,
    INDEX idx_queue (queue)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE failed_jobs (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid        VARCHAR(255)    NOT NULL UNIQUE,
    connection  TEXT            NOT NULL,
    queue       TEXT            NOT NULL,
    payload     LONGTEXT        NOT NULL,
    exception   LONGTEXT        NOT NULL,
    failed_at   TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- VIEWS (optional, for convenience)
-- ============================================================

-- Active posts for N8N stats tracker
CREATE OR REPLACE VIEW v_active_posts AS
SELECT
    id         AS local_post_id,
    fb_post_id
FROM fb_posts
WHERE status = 'published'
  AND fb_post_id IS NOT NULL
  AND created_at >= DATE_SUB(NOW(), INTERVAL 90 DAY);

-- Client overview for dashboard
CREATE OR REPLACE VIEW v_client_overview AS
SELECT
    c.id,
    c.name,
    c.platform,
    c.fb_user_id,
    c.profile_picture,
    c.is_blocked,
    c.total_interactions,
    c.first_seen_at,
    c.last_interaction_at,
    c.tags,
    COUNT(DISTINCT ci.id) AS interaction_count
FROM clients c
LEFT JOIN client_interactions ci ON ci.client_id = c.id
GROUP BY c.id;
