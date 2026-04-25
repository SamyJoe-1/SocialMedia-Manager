# Social Media & Email Manager — Full Project Blueprint
## Version: 1.0 | Milestone 1: Facebook Only

> This document is written for an AI model to build the project from scratch. Every section explains the WHY, WHAT, and HOW with no assumptions.

---

## TABLE OF CONTENTS

1. Project Overview
2. Milestone 1 Exact Scope
3. Tech Stack
4. Full Architecture
5. Environment Variables
6. Facebook App Setup Requirements
7. N8N Setup & Configuration
8. N8N Workflows — Node by Node
9. N8N ↔ Laravel Communication Contract
10. Laravel Project Structure
11. Database Schema — Every Table Every Column
12. Laravel Models
13. Laravel Routes
14. Laravel Controllers
15. Laravel Services
16. Feature Flag System
17. Client Management System
18. Milestone 1 Completion Checklist
19. Future Milestones
20. Known Facebook API Limitations

---

## 1. PROJECT OVERVIEW

This is a **single-user social media and email management platform**.
The owner (admin) uses a web dashboard (Laravel) to:

- Read incoming posts, comments, mentions from social media platforms
- Reply to, react to, and manage those interactions
- Publish new content to social media
- Track post performance and ad campaigns
- Identify and manage recurring people (called "clients") who interact with the page

The automation engine is **N8N** (self-hosted). N8N handles all direct communication
with Facebook's API. Laravel never talks to Facebook directly — it only talks to N8N,
and N8N talks to Facebook. This keeps token management, API rate limiting, and
platform logic isolated in N8N.

**Data flow summary:**

```
Facebook --> N8N --> Laravel DB --> Admin Dashboard
Dashboard --> Laravel API --> N8N --> Facebook
```

---

## 2. MILESTONE 1 EXACT SCOPE

### ENABLED in Milestone 1:
- [x] Facebook: Receive new page posts (via webhook)
- [x] Facebook: Track post stats — likes count, comments count, shares count (scheduled every 15min + manual trigger)
- [x] Facebook: Manage comments — view, reply single, reply bulk, react with emoji
- [x] Facebook: Publish new post — text only, with image(s), with video, with link, scheduled post
- [x] Facebook: Shares count display (WHO shared is NOT possible — see section 20)
- [x] Facebook: Mentions tracker — posts and comments that mention/tag the page
- [x] Facebook: Edit own page post (message text only — FB API limitation)
- [x] Facebook: Delete own page post
- [x] Facebook: Campaign tracker — list campaigns, status, budget, basic insights
- [x] Client Management: People who comment or mention the page appear in "Clients" section
- [x] Feature flag system: all non-Facebook features exist in DB but are DISABLED

### DISABLED in Milestone 1 (feature exists in code but gated by flag):
- [ ] Instagram (all features)
- [ ] Twitter/X (all features)
- [ ] LinkedIn (all features)
- [ ] TikTok (all features)
- [ ] Email (Gmail, Outlook)
- [ ] WhatsApp Business

---

## 3. TECH STACK

| Layer              | Tool            | Version | Purpose                                     |
|--------------------|-----------------|---------|---------------------------------------------|
| Backend Framework  | Laravel         | 11.x    | API, dashboard, business logic              |
| PHP                | PHP             | 8.2+    | Runtime                                     |
| Frontend (Blade)   | Livewire        | 3.x     | Reactive UI without full SPA                |
| CSS                | Tailwind CSS    | 3.x     | Styling                                     |
| Database           | MySQL           | 8.0+    | Primary data store                          |
| Cache & Queue      | Redis           | 7.x     | Queue driver, cache driver                  |
| Queue Worker       | Laravel Horizon | latest  | Manages async jobs                          |
| Automation Engine  | N8N             | latest  | Connects to all external APIs (self-hosted) |
| Reverse Proxy      | Nginx           | latest  | Routes traffic to Laravel + N8N             |
| Process Manager    | Supervisor      | latest  | Keeps queue workers alive                   |
| SSL                | Let's Encrypt   | -       | HTTPS (required by FB webhooks)             |
| Real-time          | Laravel Reverb  | latest  | WebSockets for live dashboard updates       |

---

## 4. FULL ARCHITECTURE

```
+-------------------------------------------------------------+
|                        YOUR VPS                             |
|                                                             |
|  +----------+    :80/:443    +-------------------------+   |
|  |  Nginx   |<------------->|   Laravel Application   |   |
|  |  Proxy   |                |   your-laravel-domain   |   |
|  +----+-----+                |                         |   |
|       |                      |  +-----------------+    |   |
|       | n8n.diagnify-ai.com  |  | MySQL Database  |    |   |
|       |                      |  +-----------------+    |   |
|  +----v-----+                |  +-----------------+    |   |
|  |   N8N    |                |  | Redis Cache     |    |   |
|  |  :5678   |                |  +-----------------+    |   |
|  +----+-----+                |  +-----------------+    |   |
|       |                      |  | Reverb WebSocket|    |   |
|       |                      |  +-----------------+    |   |
|       |                      +-------------------------+   |
+-------+-----------------------------------------------------+
        |
        | HTTPS
        v
+-----------------------+
|   Facebook Graph API  |
|   graph.facebook.com  |
|   Marketing API       |
+-----------------------+

FLOW DIRECTIONS:

[Inbound - Facebook to System]
Facebook sends webhook POST -> Nginx -> N8N Webhook Node
N8N parses event -> N8N calls Laravel Internal API -> Laravel stores in MySQL
Laravel fires WebSocket event -> Browser updates in real-time

[Outbound - System to Facebook]
Admin clicks action in Browser -> Laravel validates + queues
Laravel calls N8N trigger webhook -> N8N executes Graph API call
N8N reports result back to Laravel -> Laravel updates DB -> Browser confirms

[Scheduled - System pulls Facebook]
N8N Schedule Trigger fires -> N8N calls Graph API (stats, mentions, campaigns)
N8N sends data to Laravel Internal API -> Laravel stores/updates DB
```

---

## 5. ENVIRONMENT VARIABLES

### Laravel `.env` file — every variable explained:

```env
# APP
APP_NAME="Social Manager"
APP_ENV=production
APP_KEY=                          # Run: php artisan key:generate
APP_DEBUG=false
APP_URL=https://your-laravel-domain.com    # Your Laravel dashboard domain with HTTPS

# DATABASE
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=social_manager
DB_USERNAME=social_manager_user
DB_PASSWORD=STRONG_PASSWORD_HERE

# CACHE AND QUEUE
CACHE_DRIVER=redis
QUEUE_CONNECTION=redis
SESSION_DRIVER=redis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379

# BROADCAST (WebSocket)
BROADCAST_DRIVER=reverb
REVERB_APP_ID=your_reverb_app_id
REVERB_APP_KEY=your_reverb_app_key
REVERB_APP_SECRET=your_reverb_app_secret
REVERB_HOST=your-laravel-domain.com
REVERB_PORT=8080
REVERB_SCHEME=https

# N8N COMMUNICATION
N8N_BASE_URL=https://n8n.diagnify-ai.com        # Public published N8N webhook domain
N8N_WEBHOOK_SECRET=RANDOM_STRING_32_CHARS       # Laravel sends this to N8N to verify requests
N8N_API_KEY=                                     # N8N API key (generate in N8N settings)

# N8N WEBHOOK TRIGGER PATHS
N8N_WEBHOOK_PUBLISH_POST=https://n8n.diagnify-ai.com/webhook/publish-post
N8N_WEBHOOK_REPLY_COMMENT=https://n8n.diagnify-ai.com/webhook/reply-comment
N8N_WEBHOOK_REACT_COMMENT=https://n8n.diagnify-ai.com/webhook/reply-comment
N8N_WEBHOOK_EDIT_POST=https://n8n.diagnify-ai.com/webhook/edit-post
N8N_WEBHOOK_DELETE_POST=https://n8n.diagnify-ai.com/webhook/edit-post
N8N_WEBHOOK_MANUAL_STATS=https://n8n.diagnify-ai.com/webhook/manual-stats-update
N8N_WEBHOOK_MANUAL_MENTIONS=https://n8n.diagnify-ai.com/webhook/manual-mentions

# SECURITY
N8N_INTERNAL_TOKEN=RANDOM_STRING_64_CHARS       # N8N sends this to Laravel to verify it's N8N
ADMIN_EMAIL=your@email.com
ADMIN_PASSWORD=STRONG_ADMIN_PASSWORD
```

### N8N Environment Variables (set in N8N's own `.env` or docker-compose):

```env
FB_PAGE_ACCESS_TOKEN=          # Long-lived Page Access Token
FB_APP_ID=                     # Your Facebook App ID
FB_APP_SECRET=                 # Your Facebook App Secret
FB_PAGE_ID=                    # Your Facebook Page ID (numeric)
FB_AD_ACCOUNT_ID=              # Your Ad Account ID (format: act_XXXXXXXXX)
FB_WEBHOOK_VERIFY_TOKEN=       # String you define, registered in Meta webhook settings
FB_API_VERSION=v19.0           # Facebook Graph API version

LARAVEL_BASE_URL=http://127.0.0.1:80
LARAVEL_N8N_TOKEN=             # Same as N8N_INTERNAL_TOKEN in Laravel
```

---

## 6. FACEBOOK APP SETUP REQUIREMENTS

### Steps (done manually in Meta Developer Console):

**Step 1: Create a Facebook App**
- Go to: https://developers.facebook.com/apps/
- Create App -> Type: "Business"

**Step 2: Add Products**
- Add "Facebook Login" product
- Add "Webhooks" product
- If using ads: Add "Marketing API" product

**Step 3: Required Permissions (for your own page — no app review needed)**
- `pages_show_list`
- `pages_read_engagement`
- `pages_manage_posts`
- `pages_manage_engagement`
- `pages_read_user_content`
- `pages_manage_ads`
- `read_insights`

**Step 4: Generate Page Access Token**
- In Graph API Explorer -> Select App -> Select Page -> Generate token
- Exchange for Long-Lived token (60 days)
- Store in N8N env: `FB_PAGE_ACCESS_TOKEN`

**Step 5: Register Webhook**
- App Dashboard -> Webhooks -> New Subscription -> Page
- Callback URL: `https://n8n.diagnify-ai.com/webhook/fb-verify`
  (Use the published N8N webhook URL, not a Laravel `/n8n/*` path proxy)
- Verify Token: same as `FB_WEBHOOK_VERIFY_TOKEN` env var
- Subscribe to fields: `feed`, `mention`

**Step 6: Subscribe Page to App**
```
POST https://graph.facebook.com/v19.0/{page-id}/subscribed_apps
     with access_token={page_token}&subscribed_fields=feed,mention
```

---

## 7. N8N SETUP & CONFIGURATION

### Installation (Docker recommended):
```bash
docker run -d \
  --name n8n \
  -p 5678:5678 \
  -v ~/.n8n:/home/node/.n8n \
  --env-file /etc/n8n/.env \
  n8nio/n8n
```

### Nginx config for a dedicated N8N subdomain:
```nginx
server {
    listen 443 ssl http2;
    server_name n8n.diagnify-ai.com;

    location / {
        proxy_pass http://127.0.0.1:5678;
        proxy_http_version 1.1;
        proxy_set_header Upgrade $http_upgrade;
        proxy_set_header Connection 'upgrade';
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_cache_bypass $http_upgrade;
    }
}
```

### N8N Credentials to create in N8N UI:
- Laravel Internal API: Header Auth -> `X-N8N-Token` -> `{LARAVEL_N8N_TOKEN value}`

### Importing Workflows:
1. Open N8N at `https://n8n.diagnify-ai.com`
2. Click "+" -> "Import from file"
3. Import each JSON from the `/n8n/` directory
4. After import, activate each workflow (toggle switch)

---

## 8. N8N WORKFLOWS — NODE BY NODE

### WORKFLOW 01: FB Webhook Receiver & Dispatcher
**File:** `n8n/workflow_01_fb_webhook.json`
**Purpose:** Receives ALL Facebook webhook events. Verifies with FB. Routes events.

**Trigger:** Facebook sends POST to `https://n8n.diagnify-ai.com/webhook/fb-events`
**Verification:** Facebook sends GET to `https://n8n.diagnify-ai.com/webhook/fb-verify`

**Nodes:**

**1. [Webhook GET] FB Verify** — `n8n-nodes-base.webhook`
- Method: GET, Path: `fb-verify`, Response mode: `responseNode`
- Facebook hits this to verify webhook ownership

**2. [Code] Extract Hub Challenge** — `n8n-nodes-base.code`
- Reads `hub.mode`, `hub.verify_token`, `hub.challenge` from query params
- Verifies `hub.verify_token === $env.FB_WEBHOOK_VERIFY_TOKEN`
- Returns `{challenge: value}` if valid, `{challenge: ""}` if not

**3. [Respond To Webhook] Send Challenge** — `n8n-nodes-base.respondToWebhook`
- Responds with plain text: `={{$json.challenge}}`
- Status: 200 (Facebook requires the exact challenge string)

**4. [Webhook POST] FB Events** — `n8n-nodes-base.webhook`
- Method: POST, Path: `fb-events`, Response mode: `responseNode`
- Receives real Facebook events

**5. [Respond To Webhook] Acknowledge** — `n8n-nodes-base.respondToWebhook`
- Immediately responds 200 to Facebook
- Facebook requires response within 20 seconds or it retries

**6. [Code] Parse FB Event** — `n8n-nodes-base.code`
- FB format: `{object: "page", entry: [{id, time, changes: [{field, value}]}]}`
- Extracts all entries and changes, flattens to: `{event_type, page_id, data}`
- event_type values: `post`, `comment`, `reaction`, `mention`, `status`

**7. [Switch] Route By Event Type** — `n8n-nodes-base.switch`
- `post` -> output 0
- `comment` -> output 1
- `reaction` -> output 2
- `mention` -> output 3
- other -> output 4 (logged and ignored)

**8–11. [HTTP Request] Send Event to Laravel** — `n8n-nodes-base.httpRequest`
- POST to respective `/api/n8n/webhook/{type}` endpoint
- Header: `X-N8N-Token: $env.LARAVEL_N8N_TOKEN`

---

### WORKFLOW 02: FB Stats Tracker
**File:** `n8n/workflow_02_fb_stats_tracker.json`
**Purpose:** Pulls stats (likes, comments, shares counts) for tracked posts every 15 min.

**Nodes:**

**1. [Schedule Trigger] Every 15 Min** — Interval: 15 minutes

**2. [Webhook] Manual Trigger**
- Path: `manual-stats-update`
- Admin can hit this to force-refresh. Responds immediately 200.

**3. [HTTP Request] Get Post IDs from Laravel**
- GET `$env.LARAVEL_BASE_URL/api/n8n/posts/active`
- Returns `[{local_post_id, fb_post_id}]` for posts < 90 days old

**4. [Split In Batches] Loop Posts** — Batch size: 5 (rate limit safety)

**5. [HTTP Request] Get Post Stats from FB**
- GET `https://graph.facebook.com/$env.FB_API_VERSION/{fb_post_id}`
- fields: `id,likes.summary(true),comments.summary(true),shares,reactions.summary(true)`
- access_token: `$env.FB_PAGE_ACCESS_TOKEN`

**6. [Code] Format Stats Data**
- Extracts: `likes_count`, `comments_count`, `shares_count`, `reactions_count`
- Maps back to `local_post_id`

**7. [HTTP Request] Send Stats to Laravel**
- POST `$env.LARAVEL_BASE_URL/api/n8n/posts/stats`
- Body: `[{local_post_id, likes_count, comments_count, shares_count}]`

---

### WORKFLOW 03: FB Comment Manager
**File:** `n8n/workflow_03_fb_comment_manager.json`
**Purpose:** Handles all comment actions triggered by the admin from the dashboard.

**Nodes:**

**1. [Webhook] Receive Action**
- Path: `reply-comment`, Method: POST
- Payload: `{action, comment_id, message?, reaction_type?, bulk_targets?[]}`
- action values: `reply`, `bulk_reply`, `react`, `delete_comment`

**2. [Code] Validate Request** — Verifies `X-Webhook-Secret` header

**3. [Respond To Webhook] Acknowledge** — Responds 200 immediately, processing continues async

**4. [Switch] Route By Action**
- `reply` -> 0, `bulk_reply` -> 1, `react` -> 2, `delete_comment` -> 3

**5. [HTTP Request] Single Reply**
- POST `https://graph.facebook.com/$env.FB_API_VERSION/{comment_id}/comments`
- Body: `{message, access_token}`

**6. [Split In Batches] Bulk Reply Loop** — Batch size: 3

**7. [HTTP Request] Bulk Reply Each** — Same as single reply inside loop

**8. [HTTP Request] Add Reaction**
- POST `https://graph.facebook.com/$env.FB_API_VERSION/{comment_id}/reactions`
- Body: `{type: "LIKE|LOVE|HAHA|WOW|SAD|ANGRY", access_token}`

**9. [HTTP Request] Delete Comment**
- DELETE `https://graph.facebook.com/$env.FB_API_VERSION/{comment_id}`

**10. [HTTP Request] Report Result to Laravel**
- POST `$env.LARAVEL_BASE_URL/api/n8n/actions/result`
- Body: `{action_id, success, result_data}`

---

### WORKFLOW 04: FB Publish Post
**File:** `n8n/workflow_04_fb_publish_post.json`
**Purpose:** Publishes posts. Handles text, image, video, link, carousel, scheduled.

**Nodes:**

**1. [Webhook] Receive Publish Request**
- Path: `publish-post`, Method: POST
- Payload: `{message, post_type, media_urls?[], link_url?, scheduled_time?, local_post_id}`
- post_type: `text`, `photo`, `video`, `link`, `carousel`

**2. [Respond To Webhook] Acknowledge** — Responds 200 immediately

**3. [Switch] Route By Post Type** — text->0, photo->1, video->2, link->3, carousel->4

**4. [HTTP Request] Publish Text Post**
- POST `https://graph.facebook.com/$env.FB_API_VERSION/$env.FB_PAGE_ID/feed`
- Body: `{message, published: true, access_token}`
- If scheduled: `published: false, scheduled_publish_time: unix_timestamp`

**5. [HTTP Request] Upload Photo** (for photo/carousel)
- POST `https://graph.facebook.com/$env.FB_API_VERSION/$env.FB_PAGE_ID/photos`
- Body form-data: `url={media_url}&published=false&access_token={token}`
- Returns: `{id: photo_id}`

**6. [Code] Build Carousel Payload**
- Builds `attached_media` array: `[{media_fbid: "id1"}, {media_fbid: "id2"}]`

**7. [HTTP Request] Publish Photo/Carousel Post**
- POST to `/feed` with `{message, attached_media: [...], access_token}`

**8. [HTTP Request] Publish Video Post**
- POST `https://graph-video.facebook.com/$env.FB_API_VERSION/$env.FB_PAGE_ID/videos`
- Body: `{file_url, description: message, access_token}`

**9. [HTTP Request] Publish Link Post**
- POST to `/feed` with `{message, link: url, access_token}`

**10. [HTTP Request] Report FB Post ID to Laravel**
- POST `$env.LARAVEL_BASE_URL/api/n8n/posts/published`
- Body: `{local_post_id, fb_post_id, published_at}`

---

### WORKFLOW 05: FB Mentions Tracker
**File:** `n8n/workflow_05_fb_mentions_tracker.json`
**Purpose:** Polls for posts/comments that tag/mention the page. Runs every 30 min.

**Nodes:**

**1. [Schedule Trigger] Every 30 Min**

**2. [HTTP Request] Get Tagged Posts**
- GET `https://graph.facebook.com/$env.FB_API_VERSION/$env.FB_PAGE_ID/tagged`
- fields: `id,message,story,created_time,from,permalink_url,type`

**3. [HTTP Request] Get Comment Mentions**
- GET `https://graph.facebook.com/$env.FB_API_VERSION/$env.FB_PAGE_ID/mentions`

**4. [Code] Merge and Deduplicate**
- Merges both arrays, deduplicates by `id`
- Adds `mention_type: "post" or "comment"`

**5. [HTTP Request] Send to Laravel**
- POST `$env.LARAVEL_BASE_URL/api/n8n/mentions`
- Laravel deduplicates again using `fb_mention_id` unique constraint

---

### WORKFLOW 06: FB Edit & Delete Post
**File:** `n8n/workflow_06_fb_edit_delete.json`
**Purpose:** Edits or deletes page posts.

**Nodes:**

**1. [Webhook] Receive Request**
- Path: `edit-post`, Payload: `{action: "edit"|"delete", fb_post_id, local_post_id, new_message?}`

**2. [Respond To Webhook] Acknowledge**

**3. [Switch] Edit or Delete** — edit->0, delete->1

**4. [HTTP Request] Edit Post**
- POST `https://graph.facebook.com/$env.FB_API_VERSION/{fb_post_id}`
- Body: `{message: new_message, access_token}`
- LIMITATION: Only message text can be edited, not media

**5. [HTTP Request] Delete Post**
- DELETE `https://graph.facebook.com/$env.FB_API_VERSION/{fb_post_id}`

**6. [HTTP Request] Report Result to Laravel**
- POST `$env.LARAVEL_BASE_URL/api/n8n/posts/action-result`

---

### WORKFLOW 07: FB Campaign Tracker
**File:** `n8n/workflow_07_fb_campaigns.json`
**Purpose:** Pulls campaign list + insights from Facebook Marketing API hourly.

**Nodes:**

**1. [Schedule Trigger] Every Hour**

**2. [HTTP Request] Get Campaigns**
- GET `https://graph.facebook.com/$env.FB_API_VERSION/$env.FB_AD_ACCOUNT_ID/campaigns`
- fields: `id,name,status,objective,daily_budget,lifetime_budget,budget_remaining,start_time,stop_time`

**3. [Split In Batches] Loop Campaigns** — Batch size: 5

**4. [HTTP Request] Get Campaign Insights**
- GET `https://graph.facebook.com/$env.FB_API_VERSION/{campaign_id}/insights`
- fields: `campaign_id,campaign_name,impressions,clicks,spend,reach,cpc,cpm,ctr,frequency`
- date_preset: `last_30d`

**5. [Code] Merge Campaign + Insights**
- Joins by campaign_id
- Normalizes budgets (FB returns in cents, divide by 100)

**6. [HTTP Request] Send to Laravel**
- POST `$env.LARAVEL_BASE_URL/api/n8n/campaigns`

---

## 9. N8N <-> LARAVEL COMMUNICATION CONTRACT

### Endpoints Laravel exposes FOR N8N (all require `X-N8N-Token` header):

```
POST /api/n8n/webhook/post
  Body: {fb_post_id, page_id, message, story, created_time, permalink_url, from, attachments}
  Action: Upsert fb_posts, fire WebSocket event

POST /api/n8n/webhook/comment
  Body: {fb_comment_id, fb_post_id, message, from: {name,id}, created_time, parent_id}
  Action: Upsert fb_comments, upsert client, create interaction, fire WebSocket

POST /api/n8n/webhook/reaction
  Body: {fb_reaction_id, fb_post_id, reaction_type, from, created_time}
  Action: Upsert fb_reactions

POST /api/n8n/webhook/mention
  Body: {fb_mention_id, mention_type, message, from, permalink_url, created_time}
  Action: Upsert fb_mentions, upsert client, fire WebSocket

POST /api/n8n/posts/stats
  Body: [{local_post_id, likes_count, comments_count, shares_count, reactions_count}]
  Action: Update fb_posts stats columns, update stats_refreshed_at

POST /api/n8n/posts/published
  Body: {local_post_id, fb_post_id, published_at}
  Action: Update fb_posts status=published, set fb_post_id

POST /api/n8n/posts/action-result
  Body: {local_post_id, action, success, error}
  Action: Update post, log result

POST /api/n8n/actions/result
  Body: {action_id, success, result_data}
  Action: Update action_logs row

POST /api/n8n/mentions
  Body: [{fb_mention_id, ...}]
  Action: Upsert each using fb_mention_id as unique key

POST /api/n8n/campaigns
  Body: [{fb_campaign_id, name, status, objective, daily_budget, insights: {...}}]
  Action: Upsert fb_campaigns + fb_campaign_insights

GET /api/n8n/posts/active
  Returns: [{local_post_id, fb_post_id}] for posts created < 90 days ago
```

### Endpoints N8N exposes FOR Laravel:

```
POST https://n8n.diagnify-ai.com/webhook/publish-post
  Called by: PostController@store
  Body: {local_post_id, message, post_type, media_urls?, link_url?, scheduled_time?}

POST https://n8n.diagnify-ai.com/webhook/reply-comment
  Called by: CommentController@reply / bulkReply / react
  Body varies by action type

POST https://n8n.diagnify-ai.com/webhook/edit-post
  Called by: PostController@update or destroy
  Body: {action_id, action: "edit"|"delete", local_post_id, fb_post_id, new_message?}

POST https://n8n.diagnify-ai.com/webhook/manual-stats-update
  Called by: PostController@refreshStats
  Body: {} (N8N pulls post list itself)
```

---

## 10. LARAVEL PROJECT STRUCTURE

```
app/
  Http/
    Controllers/
      Auth/
        LoginController.php           # Single admin login
      Api/
        N8n/
          WebhookController.php       # Receives all N8N inbound pushes
          PostController.php          # N8N reports post status/stats
          CampaignController.php      # N8N reports campaign data
          ActionResultController.php  # N8N reports action results
      Dashboard/
        DashboardController.php       # Main dashboard view
      Facebook/
        PostController.php            # View/create/edit/delete posts
        CommentController.php         # View/reply/react to comments
        MentionController.php         # View mentions
        CampaignController.php        # View campaigns
      Clients/
        ClientController.php          # View and manage client profiles
      SettingsController.php          # Feature flags management
    Middleware/
      N8nTokenMiddleware.php          # Validates X-N8N-Token header
      FeatureEnabled.php              # Checks feature flag before route
    Requests/
      Facebook/
        PublishPostRequest.php
        ReplyCommentRequest.php
        BulkReplyRequest.php
      N8n/
        WebhookPostRequest.php
        WebhookCommentRequest.php
  Models/
    User.php                          # Admin user (single user)
    Feature.php                       # Feature flags
    FbPost.php                        # Facebook posts
    FbComment.php                     # Facebook comments
    FbReaction.php                    # Reactions on posts
    FbMention.php                     # Mentions of the page
    FbCampaign.php                    # Ad campaigns
    FbCampaignInsight.php             # Campaign insights snapshots
    ActionLog.php                     # Admin action audit trail
    Client.php                        # People who interact with the page
    ClientInteraction.php             # Individual interactions from clients
  Services/
    N8nService.php                    # Calls N8N webhook URLs
    ClientService.php                 # Upserts client from FB user data
    FeatureService.php                # Checks/toggles feature flags
    Facebook/
      PostService.php
      CommentService.php
  Events/
    NewPostReceived.php               # WebSocket: new inbound post
    NewCommentReceived.php            # WebSocket: new comment
    NewMentionReceived.php            # WebSocket: new mention
    PostStatsUpdated.php              # WebSocket: stats refreshed
  Livewire/
    Dashboard/
      ActivityFeed.php
    Facebook/
      PostList.php
      PostComposer.php
      CommentSection.php
      MentionsList.php
      CampaignDashboard.php
    Clients/
      ClientList.php
  Console/
    Commands/
      RefreshFbTokenCommand.php       # Manual FB token refresh helper

resources/
  views/
    layouts/
      app.blade.php                   # Main layout with sidebar nav
    auth/
      login.blade.php
    dashboard/
      index.blade.php
    facebook/
      posts/
        index.blade.php
        show.blade.php                # Post detail + comments section
        composer.blade.php
      mentions/
        index.blade.php
      campaigns/
        index.blade.php
        show.blade.php
    clients/
      index.blade.php
      show.blade.php
    settings/
      features.blade.php

database/
  migrations/
  seeders/
    FeatureSeeder.php                 # Seeds all features, FB enabled, rest disabled
    AdminUserSeeder.php               # Creates the single admin user

routes/
  web.php                             # Dashboard routes (auth protected)
  api.php                             # N8N API routes (token protected)

config/
  n8n.php                             # N8N config (base_url, secret, webhook paths)
```

---

## 11. DATABASE SCHEMA — EVERY TABLE EVERY COLUMN

### Table: `users`
```
id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY
name              VARCHAR(255)
email             VARCHAR(255) UNIQUE
password          VARCHAR(255)
remember_token    VARCHAR(100) NULL
email_verified_at TIMESTAMP NULL
created_at        TIMESTAMP
updated_at        TIMESTAMP
```

### Table: `features`
```
id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY
key         VARCHAR(100) UNIQUE    e.g. "facebook_feed"
platform    VARCHAR(50)            e.g. "facebook", "instagram", "email"
name        VARCHAR(255)           e.g. "Facebook Feed"
description TEXT
is_enabled  TINYINT(1) DEFAULT 0

INDEX: platform

Rows to seed:
  facebook_feed      | facebook  | is_enabled=1
  facebook_stats     | facebook  | is_enabled=1
  facebook_comments  | facebook  | is_enabled=1
  facebook_publish   | facebook  | is_enabled=1
  facebook_mentions  | facebook  | is_enabled=1
  facebook_campaigns | facebook  | is_enabled=1
  instagram_feed     | instagram | is_enabled=0
  instagram_comments | instagram | is_enabled=0
  instagram_publish  | instagram | is_enabled=0
  instagram_mentions | instagram | is_enabled=0
  twitter_feed       | twitter   | is_enabled=0
  twitter_publish    | twitter   | is_enabled=0
  linkedin_feed      | linkedin  | is_enabled=0
  linkedin_publish   | linkedin  | is_enabled=0
  email_inbox        | email     | is_enabled=0
  email_send         | email     | is_enabled=0
```

### Table: `fb_posts`
```
id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY
fb_post_id          VARCHAR(100) UNIQUE NULL
page_id             VARCHAR(100)
source              ENUM('page','visitor')
direction           ENUM('inbound','outbound')
message             TEXT NULL
story               VARCHAR(500) NULL
permalink_url       VARCHAR(500) NULL
status              ENUM('draft','queued','published','scheduled','failed','deleted') DEFAULT 'draft'
post_type           ENUM('text','photo','video','link','carousel') DEFAULT 'text'
scheduled_at        TIMESTAMP NULL
published_at        TIMESTAMP NULL
media_urls          JSON NULL              -- ["url1","url2"]
link_url            VARCHAR(500) NULL
likes_count         INT UNSIGNED DEFAULT 0
comments_count      INT UNSIGNED DEFAULT 0
shares_count        INT UNSIGNED DEFAULT 0
reactions_count     INT UNSIGNED DEFAULT 0
fb_from_id          VARCHAR(100) NULL
fb_from_name        VARCHAR(255) NULL
stats_refreshed_at  TIMESTAMP NULL
created_at          TIMESTAMP
updated_at          TIMESTAMP

INDEXES: fb_post_id, page_id, status, direction, source, created_at
```

### Table: `fb_comments`
```
id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY
fb_comment_id     VARCHAR(100) UNIQUE
fb_post_id        VARCHAR(100)
local_post_id     BIGINT UNSIGNED NULL
parent_comment_id VARCHAR(100) NULL          -- null = top-level, set = reply
message           TEXT
fb_from_id        VARCHAR(100)
fb_from_name      VARCHAR(255)
fb_from_picture   VARCHAR(500) NULL
client_id         BIGINT UNSIGNED NULL
is_replied        TINYINT(1) DEFAULT 0
is_hidden         TINYINT(1) DEFAULT 0
created_at        TIMESTAMP
updated_at        TIMESTAMP

INDEXES: fb_comment_id, fb_post_id, local_post_id, fb_from_id, client_id, created_at
FOREIGN KEY: local_post_id -> fb_posts.id ON DELETE SET NULL
FOREIGN KEY: client_id -> clients.id ON DELETE SET NULL
```

### Table: `fb_reactions`
```
id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY
fb_post_id      VARCHAR(100)
local_post_id   BIGINT UNSIGNED NULL
reaction_type   ENUM('LIKE','LOVE','HAHA','WOW','SAD','ANGRY')
fb_from_id      VARCHAR(100)
fb_from_name    VARCHAR(255)
client_id       BIGINT UNSIGNED NULL
created_at      TIMESTAMP
updated_at      TIMESTAMP

UNIQUE KEY: (fb_post_id, fb_from_id)
INDEXES: fb_post_id, fb_from_id
```

### Table: `fb_mentions`
```
id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY
fb_mention_id   VARCHAR(100) UNIQUE
mention_type    ENUM('post','comment')
message         TEXT NULL
permalink_url   VARCHAR(500) NULL
fb_from_id      VARCHAR(100)
fb_from_name    VARCHAR(255)
fb_from_picture VARCHAR(500) NULL
client_id       BIGINT UNSIGNED NULL
is_read         TINYINT(1) DEFAULT 0
created_at      TIMESTAMP
updated_at      TIMESTAMP

INDEXES: fb_mention_id, fb_from_id, is_read, created_at
```

### Table: `fb_campaigns`
```
id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY
fb_campaign_id    VARCHAR(100) UNIQUE
name              VARCHAR(500)
status            ENUM('ACTIVE','PAUSED','DELETED','ARCHIVED','UNKNOWN')
objective         VARCHAR(100) NULL
daily_budget      DECIMAL(10,2) NULL
lifetime_budget   DECIMAL(10,2) NULL
budget_remaining  DECIMAL(10,2) NULL
start_time        TIMESTAMP NULL
stop_time         TIMESTAMP NULL
last_synced_at    TIMESTAMP NULL
created_at        TIMESTAMP
updated_at        TIMESTAMP

INDEX: fb_campaign_id, status
```

### Table: `fb_campaign_insights`
```
id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY
campaign_id     BIGINT UNSIGNED NOT NULL    FK -> fb_campaigns.id
fb_campaign_id  VARCHAR(100)
date_start      DATE
date_stop       DATE
impressions     BIGINT UNSIGNED DEFAULT 0
clicks          BIGINT UNSIGNED DEFAULT 0
reach           BIGINT UNSIGNED DEFAULT 0
spend           DECIMAL(10,2) DEFAULT 0.00
cpc             DECIMAL(10,4) NULL
cpm             DECIMAL(10,4) NULL
ctr             DECIMAL(10,4) NULL
frequency       DECIMAL(10,4) NULL
actions         JSON NULL
created_at      TIMESTAMP
updated_at      TIMESTAMP

INDEXES: campaign_id, date_start
FOREIGN KEY: campaign_id -> fb_campaigns.id ON DELETE CASCADE
```

### Table: `clients`
```
id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY
platform            ENUM('facebook','instagram','twitter','email') DEFAULT 'facebook'
fb_user_id          VARCHAR(100) NULL UNIQUE
name                VARCHAR(255)
profile_picture     VARCHAR(500) NULL
profile_url         VARCHAR(500) NULL
notes               TEXT NULL
tags                JSON NULL              -- ["vip","complaint"]
is_blocked          TINYINT(1) DEFAULT 0
first_seen_at       TIMESTAMP NULL
last_interaction_at TIMESTAMP NULL
total_interactions  INT UNSIGNED DEFAULT 0
created_at          TIMESTAMP
updated_at          TIMESTAMP

INDEXES: fb_user_id, platform, is_blocked, last_interaction_at
```

### Table: `client_interactions`
```
id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY
client_id        BIGINT UNSIGNED NOT NULL
interaction_type ENUM('comment','mention','reaction','message')
reference_type   VARCHAR(50)           -- 'fb_comment', 'fb_mention', 'fb_reaction'
reference_id     BIGINT UNSIGNED NULL
content          TEXT NULL
fb_post_id       VARCHAR(100) NULL
created_at       TIMESTAMP

INDEXES: client_id, interaction_type, created_at
FOREIGN KEY: client_id -> clients.id ON DELETE CASCADE
```

### Table: `action_logs`
```
id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY
action_type     VARCHAR(100)              -- 'reply_comment','publish_post','delete_post'
platform        VARCHAR(50) DEFAULT 'facebook'
status          ENUM('pending','success','failed') DEFAULT 'pending'
payload         JSON NULL
result          JSON NULL
error_message   TEXT NULL
reference_type  VARCHAR(50) NULL
reference_id    BIGINT UNSIGNED NULL
created_at      TIMESTAMP
updated_at      TIMESTAMP

INDEXES: action_type, status, reference_type
```

---

## 12. LARAVEL MODELS

### Feature Model
```php
// Table: features | Fillable: key, platform, name, description, is_enabled
// Cast: is_enabled -> boolean

public static function isEnabled(string $key): bool
{
    return Cache::remember("feature_{$key}", 300, fn() =>
        Feature::where('key', $key)->value('is_enabled') ?? false
    );
    // Cache cleared on toggle
}
```

### FbPost Model
```php
// Table: fb_posts | Cast: media_urls -> array
// Scopes:
//   scopePublished()  -> where status = 'published'
//   scopeOutbound()   -> where direction = 'outbound'
//   scopeInbound()    -> where direction = 'inbound'
//   scopeActive()     -> published + created_at > now()->subDays(90)
// Relationships:
//   hasMany(FbComment, 'fb_post_id', 'fb_post_id')
//   hasMany(FbReaction, 'fb_post_id', 'fb_post_id')
```

### FbComment Model
```php
// Table: fb_comments | Cast: is_replied, is_hidden -> boolean
// Relationships:
//   belongsTo(FbPost, 'local_post_id')
//   belongsTo(Client)
//   hasMany(FbComment, 'parent_comment_id', 'fb_comment_id')   <- replies
//   belongsTo(FbComment, 'parent_comment_id', 'fb_comment_id') <- parent
```

### Client Model
```php
// Table: clients | Cast: tags -> array, is_blocked -> boolean
// Relationships: hasMany(ClientInteraction), hasMany(FbComment), hasMany(FbMention)

public function addInteraction(string $type, string $refType, int $refId, string $content, ?string $postId): void
{
    $this->interactions()->create([...]);
    $this->increment('total_interactions');
    $this->update(['last_interaction_at' => now()]);
    if (!$this->first_seen_at) {
        $this->update(['first_seen_at' => now()]);
    }
}
```

### ActionLog Model
```php
// Table: action_logs | Cast: payload, result -> array

public static function record(string $type, string $platform, array $payload, string $refType, int $refId): self
{
    return static::create([
        'action_type'    => $type,
        'platform'       => $platform,
        'payload'        => $payload,
        'reference_type' => $refType,
        'reference_id'   => $refId,
        'status'         => 'pending',
    ]);
}
```

---

## 13. LARAVEL ROUTES

### `routes/web.php` (auth middleware on all):

```php
// Auth (no auth required)
GET  /login
POST /login
POST /logout

// Dashboard
GET  /

// Facebook
GET    /facebook/posts                    [feature:facebook_feed]
GET    /facebook/posts/create             [feature:facebook_publish]
POST   /facebook/posts                    [feature:facebook_publish]
GET    /facebook/posts/{post}             [feature:facebook_feed]
POST   /facebook/posts/{post}/edit        [feature:facebook_publish]
DELETE /facebook/posts/{post}             [feature:facebook_publish]
POST   /facebook/posts/refresh-stats      [feature:facebook_stats]

POST   /facebook/comments/{comment}/reply    [feature:facebook_comments]
POST   /facebook/comments/bulk-reply         [feature:facebook_comments]
POST   /facebook/comments/{comment}/react    [feature:facebook_comments]
DELETE /facebook/comments/{comment}          [feature:facebook_comments]

GET    /facebook/mentions                    [feature:facebook_mentions]
POST   /facebook/mentions/{mention}/read     [feature:facebook_mentions]

GET    /facebook/campaigns                   [feature:facebook_campaigns]
GET    /facebook/campaigns/{campaign}        [feature:facebook_campaigns]

// Clients
GET  /clients
GET  /clients/{client}
POST /clients/{client}/notes
POST /clients/{client}/tags
POST /clients/{client}/block

// Settings
GET  /settings/features
POST /settings/features/{feature}/toggle
```

### `routes/api.php` (n8n.token middleware on all):

```php
// N8N pushes inbound events
POST /api/n8n/webhook/post
POST /api/n8n/webhook/comment
POST /api/n8n/webhook/reaction
POST /api/n8n/webhook/mention
POST /api/n8n/mentions

// N8N reports results
POST /api/n8n/posts/stats
POST /api/n8n/posts/published
POST /api/n8n/posts/action-result
POST /api/n8n/actions/result
POST /api/n8n/campaigns

// N8N reads data
GET  /api/n8n/posts/active
```

---

## 14. LARAVEL CONTROLLERS

### `Api\N8n\WebhookController`

**`post(Request $request)`:**
1. Validate: fb_post_id, page_id, created_time required
2. `FbPost::updateOrCreate(['fb_post_id' => $req->fb_post_id], [...all fields])`
3. If from present: `ClientService::upsertFromFbUser($req->from)`
4. `broadcast(new NewPostReceived($post))`
5. Return `['ok' => true]`

**`comment(Request $request)`:**
1. Validate: fb_comment_id, fb_post_id, message, from, created_time
2. Find local_post_id: `FbPost::where('fb_post_id', $fb_post_id)->value('id')`
3. `FbComment::updateOrCreate(['fb_comment_id' => $req->fb_comment_id], [...])`
4. `$client = ClientService::upsertFromFbUser($req->from)`
5. `$comment->update(['client_id' => $client->id])`
6. `$client->addInteraction('comment', 'fb_comment', $comment->id, $message, $fb_post_id)`
7. `broadcast(new NewCommentReceived($comment))`

**`mention(Request $request)`:**
1. Validate required fields
2. `FbMention::updateOrCreate(['fb_mention_id' => $req->fb_mention_id], [...])`
3. `$client = ClientService::upsertFromFbUser($req->from)`
4. `$mention->update(['client_id' => $client->id])`
5. `$client->addInteraction('mention', 'fb_mention', $mention->id, $message, null)`
6. `broadcast(new NewMentionReceived($mention))`

**`mentions(Request $request)`:**
1. Validate: array required
2. `foreach $request->mentions as $item: FbMention::updateOrCreate(...)`

### `Api\N8n\PostController`

**`updateStats(Request $request)`:**
```php
foreach ($request->all() as $stat) {
    FbPost::where('id', $stat['local_post_id'])->update([
        'likes_count'       => $stat['likes_count'],
        'comments_count'    => $stat['comments_count'],
        'shares_count'      => $stat['shares_count'],
        'reactions_count'   => $stat['reactions_count'],
        'stats_refreshed_at' => now(),
    ]);
}
broadcast(new PostStatsUpdated());
```

**`markPublished(Request $request)`:**
```php
FbPost::where('id', $req->local_post_id)->update([
    'fb_post_id'   => $req->fb_post_id,
    'status'       => 'published',
    'published_at' => $req->published_at,
]);
```

**`activePostIds()`:**
```php
return FbPost::active()
    ->select('id as local_post_id', 'fb_post_id')
    ->whereNotNull('fb_post_id')
    ->get();
```

### `Facebook\PostController`

**`store(PublishPostRequest $request)`:**
1. `$post = FbPost::create([...validated, 'status' => 'queued', 'direction' => 'outbound'])`
2. `$log = ActionLog::record('publish_post', 'facebook', $request->validated(), 'fb_post', $post->id)`
3. `N8nService::triggerPublishPost($post, $log->id)`
4. `return redirect()->route('facebook.posts.index')->with('success', 'Post queued')`

**`update(Request $request, FbPost $post)`:**
1. `abort(403)` if `$post->direction !== 'outbound'`
2. Log action, call `N8nService::triggerEditPost(...)`

**`destroy(FbPost $post)`:**
1. `abort(403)` if `$post->direction !== 'outbound'` (can't delete visitor posts)
2. Log action, call `N8nService::triggerDeletePost(...)`

### `Facebook\CommentController`

**`reply(ReplyCommentRequest $request, FbComment $comment)`:**
1. `$log = ActionLog::record(...)`
2. `N8nService::triggerReplyComment($comment->fb_comment_id, $request->message, $log->id)`
3. `$comment->update(['is_replied' => true])` // optimistic update

**`bulkReply(BulkReplyRequest $request)`:**
1. `$comments = FbComment::whereIn('id', $request->comment_ids)->get()`
2. `$fbIds = $comments->pluck('fb_comment_id')->toArray()`
3. `N8nService::triggerBulkReply($fbIds, $request->message, $log->id)`
4. `FbComment::whereIn('id', $request->comment_ids)->update(['is_replied' => true])`

**`react(Request $request, FbComment $comment)`:**
1. Validate reaction_type in: LIKE, LOVE, HAHA, WOW, SAD, ANGRY
2. `N8nService::triggerReactComment($comment->fb_comment_id, $request->reaction_type, $log->id)`

### `Clients\ClientController`

**`index()`:**
```php
$clients = Client::query()
    ->when($request->platform, fn($q) => $q->where('platform', $request->platform))
    ->when($request->blocked, fn($q) => $q->where('is_blocked', 1))
    ->when($request->search, fn($q) => $q->where('name', 'LIKE', "%{$request->search}%"))
    ->orderByDesc('last_interaction_at')
    ->paginate(30);
```

---

## 15. LARAVEL SERVICES

### `N8nService`
All methods use: `Http::withHeaders(['X-Webhook-Secret' => config('n8n.secret')])->post($url, $body)`
Wrapped in try/catch — N8N failure does NOT break Laravel response.

```php
Methods:
  triggerPublishPost(FbPost $post, int $actionLogId): void
  triggerEditPost(string $fbPostId, int $localId, string $msg, int $logId): void
  triggerDeletePost(string $fbPostId, int $localId, int $logId): void
  triggerReplyComment(string $commentId, string $msg, int $logId): void
  triggerBulkReply(array $commentIds, string $msg, int $logId): void
  triggerReactComment(string $commentId, string $type, int $logId): void
  triggerManualStats(): void
  triggerManualMentions(): void
```

### `config/n8n.php`
```php
return [
    'base_url' => rtrim(env('N8N_BASE_URL', 'https://n8n.diagnify-ai.com'), '/'),
    'secret'   => env('N8N_WEBHOOK_SECRET'),
    'internal_token' => env('N8N_INTERNAL_TOKEN'),
    'webhooks' => [
        'publish_post'    => env('N8N_WEBHOOK_PUBLISH_POST', rtrim(env('N8N_BASE_URL', 'https://n8n.diagnify-ai.com'), '/').'/webhook/publish-post'),
        'reply_comment'   => env('N8N_WEBHOOK_REPLY_COMMENT', rtrim(env('N8N_BASE_URL', 'https://n8n.diagnify-ai.com'), '/').'/webhook/reply-comment'),
        'edit_post'       => env('N8N_WEBHOOK_EDIT_POST', rtrim(env('N8N_BASE_URL', 'https://n8n.diagnify-ai.com'), '/').'/webhook/edit-post'),
        'manual_stats'    => env('N8N_WEBHOOK_MANUAL_STATS', rtrim(env('N8N_BASE_URL', 'https://n8n.diagnify-ai.com'), '/').'/webhook/manual-stats-update'),
        'manual_mentions' => env('N8N_WEBHOOK_MANUAL_MENTIONS', rtrim(env('N8N_BASE_URL', 'https://n8n.diagnify-ai.com'), '/').'/webhook/manual-mentions'),
    ],
];
```

### `ClientService`
```php
public function upsertFromFbUser(array $fbUser): Client
{
    $client = Client::updateOrCreate(
        ['fb_user_id' => $fbUser['id'], 'platform' => 'facebook'],
        ['name' => $fbUser['name']]
    );
    if ($client->wasRecentlyCreated) {
        $client->update(['first_seen_at' => now()]);
    }
    return $client;
}
```

### `FeatureService`
```php
public function isEnabled(string $key): bool
{
    return Cache::remember("feature_{$key}", 300, fn() =>
        Feature::where('key', $key)->value('is_enabled') ?? false
    );
}

public function toggle(Feature $feature): void
{
    $feature->update(['is_enabled' => !$feature->is_enabled]);
    Cache::forget("feature_{$feature->key}");
}
```

---

## 16. FEATURE FLAG SYSTEM

1. `features` table has one row per feature with `is_enabled` boolean
2. `FeatureEnabled` middleware checks the flag before allowing route access
3. In Blade: `@if(Feature::isEnabled('facebook_feed'))`
4. Settings page lists all features with toggle switches
5. Disabled features: sidebar nav item is grayed out (shown, not hidden — user sees what's coming)

**`FeatureEnabled` Middleware:**
```php
// Registered as 'feature' in bootstrap/app.php
// Usage: ->middleware('feature:facebook_feed')

public function handle(Request $request, Closure $next, string $key): Response
{
    if (!Feature::isEnabled($key)) {
        if ($request->expectsJson()) {
            return response()->json(['error' => 'Feature not enabled'], 403);
        }
        return redirect()->route('dashboard')->with('error', 'This feature is not yet enabled.');
    }
    return $next($request);
}
```

**`N8nTokenMiddleware`:**
```php
// Checks: X-N8N-Token === config('n8n.internal_token')
// Returns 401 if missing or wrong
// Registered as 'n8n.token'
```

---

## 17. CLIENT MANAGEMENT SYSTEM

### Auto-creation flow:
1. N8N sends comment/mention with `from: {id, name}`
2. WebhookController calls `ClientService::upsertFromFbUser($from)`
3. `updateOrCreate(['fb_user_id' => $id])` — creates or updates
4. Comment/mention gets `client_id` FK set
5. `client->addInteraction()` creates client_interactions row + increments counter

### Client profile page shows:
- Name, profile picture, first seen date, last interaction date
- Total interaction count badge
- Tags (admin adds: "vip", "complaint", "regular", "hot-lead")
- Notes (private, only visible to admin)
- Is Blocked toggle (their comments flagged red in UI)
- Full chronological interaction history grouped by date

### Clients list shows:
- Sorted by last interaction (most recent first)
- Filters: platform, is_blocked, tag
- Search by name
- Quick stats: total interactions, last seen

---

## 18. MILESTONE 1 COMPLETION CHECKLIST

**Infrastructure:**
- [ ] N8N running on VPS
- [ ] N8N public subdomain (`n8n.diagnify-ai.com`) proxying to N8N port 5678
- [ ] SSL certificate active
- [ ] Redis running
- [ ] Supervisor running queue workers + Reverb

**Facebook Setup:**
- [ ] Facebook App created
- [ ] All required permissions granted
- [ ] Long-lived page access token in N8N env as FB_PAGE_ACCESS_TOKEN
- [ ] Webhook registered and verified
- [ ] Page subscribed to app with feed and mention fields

**N8N:**
- [ ] All 7 workflow JSON files imported
- [ ] All workflows activated (green toggle)
- [ ] N8N env vars configured

**Laravel:**
- [ ] Project installed (composer install, npm install, npm run build)
- [ ] .env configured
- [ ] php artisan key:generate done
- [ ] All migrations run
- [ ] FeatureSeeder run
- [ ] AdminUserSeeder run
- [ ] Storage linked
- [ ] Queue worker + Reverb running

**Testing:**
- [ ] Post to Facebook page -> appears in dashboard within seconds
- [ ] Comment on a post -> appears in Comments section
- [ ] Reply from dashboard -> reply appears on Facebook
- [ ] Bulk reply to 3 comments -> all replied on Facebook
- [ ] React to comment from dashboard -> reaction appears on Facebook
- [ ] Publish text post from dashboard -> appears on Facebook page
- [ ] Publish photo post -> appears with image on Facebook
- [ ] Stats refresh (manual) -> likes/comments counts update
- [ ] Mention page -> appears in Mentions section
- [ ] View campaign list with real data
- [ ] Client auto-created after first comment
- [ ] Client profile shows full interaction history
- [ ] Feature toggle: disable -> redirects; re-enable -> works

---

## 19. FUTURE MILESTONES

- **Milestone 2:** Instagram (Graph API, requires FB Page connection)
- **Milestone 3:** Email (Gmail API via OAuth2)
- **Milestone 4:** Twitter/X (API v2 — some endpoints require paid tier)
- **Milestone 5:** Multi-page Facebook support
- **Milestone 6:** Analytics dashboard (cross-platform, date range, export)
- **Milestone 7:** AI Replies (suggest/bulk AI-generated replies)

---

## 20. KNOWN FACEBOOK API LIMITATIONS

**1. WHO SHARED A POST — NOT POSSIBLE**
`GET /{post-id}?fields=shares` returns ONLY `{"count": 20}` — a number, no user list.
Facebook's privacy policy does not allow revealing who shared a post. Count-only display is the maximum.

**2. EDIT POST — MESSAGE TEXT ONLY**
After publishing, only the message text can be edited via API.
Cannot change or add photos/videos after publishing. Cannot change the link URL.

**3. PRIVATE PROFILES**
API returns name and ID for commenters.
If profile is private, profile picture and URL may be inaccessible.

**4. ACCESS TOKEN EXPIRY**
Long-lived tokens last ~60 days. Facebook does NOT notify on expiry — requests silently fail.
Plan: RefreshFbTokenCommand + manual refresh before 60-day mark.

**5. RATE LIMITS**
Graph API: 200 calls per hour per user token. Marketing API has separate stricter limits.
Stats tracker must batch requests. Tracking 200 posts every 15 min = 800 calls/hr = rate limit breach.
Solution in design: track only posts < 90 days old, batch size 5.

**6. WEBHOOK DELIVERY NOT GUARANTEED**
Facebook webhooks can fail or delay. Scheduled trackers are the fallback.
Design so scheduled pulls can correct anything webhooks missed.

**7. VISITOR POSTS — HIDE ONLY, NOT DELETE**
You can delete your own page posts via API.
For posts by visitors on your page wall: you can only hide them, not delete.
The `destroy` method in PostController must check `source !== 'visitor'`.
