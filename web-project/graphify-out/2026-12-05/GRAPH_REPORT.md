# Graph Report - web-project  (2026-12-05)

## Corpus Check
- cluster-only mode — file stats not available

## Summary
- 328 nodes · 353 edges · 127 communities (16 shown, 111 thin omitted)
- Extraction: 86% EXTRACTED · 14% INFERRED · 0% AMBIGUOUS · INFERRED: 50 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Community Hubs (Navigation)
- Community 0
- Community 1
- Community 2
- Community 3
- Community 4
- Community 5
- Community 6
- Community 7
- Community 9
- Community 10
- Community 11
- Community 12
- Community 13
- Community 14
- Community 15
- Community 17
- Community 19
- Community 20

## God Nodes (most connected - your core abstractions)
1. `db()` - 14 edges
2. `track_user_activity()` - 13 edges
3. `initChatbot()` - 13 edges
4. `current_user_id()` - 9 edges
5. `get_client_ip()` - 9 edges
6. `track_booking_funnel_step()` - 8 edges
7. `loadNode()` - 8 edges
8. `is_logged_in()` - 8 edges
9. `detect_booking_dropoff_if_left()` - 7 edges
10. `current_role()` - 7 edges

## Surprising Connections (you probably didn't know these)
- `get_linked_therapist_id()` --calls--> `db()`  [INFERRED]
  admin/includes/permissions.php → config/database.php
- `log_admin_action()` --calls--> `db()`  [INFERRED]
  admin/includes/permissions.php → config/database.php
- `check_endpoint_rate_limit()` --calls--> `db()`  [INFERRED]
  includes/core/helpers.php → config/database.php
- `record_endpoint_rate_limit()` --calls--> `db()`  [INFERRED]
  includes/core/helpers.php → config/database.php
- `get_linked_therapist_id()` --calls--> `current_user_id()`  [INFERRED]
  admin/includes/permissions.php → includes/core/auth.php

## Import Cycles
- None detected.

## Communities (127 total, 111 thin omitted)

### Community 0 - "Community 0"
Cohesion: 0.18
Nodes (19): Database, db(), PDO, booking_funnel_step_label(), detect_booking_dropoff_if_left(), ensure_user_tracking_tables(), PDO, track_booking_funnel_completed() (+11 more)

### Community 1 - "Community 1"
Cohesion: 0.12
Nodes (12): check_endpoint_rate_limit(), check_feedback_rate_limit(), compress_uploaded_media(), ensure_rate_limits_table(), generate_uuid_v4(), PDO, record_endpoint_rate_limit(), record_feedback_submission() (+4 more)

### Community 2 - "Community 2"
Cohesion: 0.25
Nodes (14): abort_admin_forbidden(), can_access_module(), can_perform_action(), current_role(), ensure_admin_audit_logs_table(), get_allowed_modules(), get_linked_therapist_id(), get_role_label() (+6 more)

### Community 3 - "Community 3"
Cohesion: 0.16
Nodes (10): render_error_page(), asset(), is_https(), is_rtl(), lang_clean_url(), lang_dir(), lang_load(), lang_resolve() (+2 more)

### Community 4 - "Community 4"
Cohesion: 0.21
Nodes (12): getStatusBadge(), login_user(), csrf_field(), csrf_meta(), csrf_require(), csrf_rotate(), csrf_token(), csrf_token_from_request() (+4 more)

### Community 5 - "Community 5"
Cohesion: 0.32
Nodes (13): initChatbot(), appendBotBubble(), appendUserBubble(), formatTime(), handleBack(), hideTypingIndicator(), loadNode(), renderOptions() (+5 more)

### Community 6 - "Community 6"
Cohesion: 0.32
Nodes (11): current_role(), current_user(), has_role(), is_admin(), is_logged_in(), is_staff(), require_admin(), require_login() (+3 more)

### Community 7 - "Community 7"
Cohesion: 0.25
Nodes (10): os, shutil, subprocess, sys, compress_file(), compress_image(), compress_video(), get_ffmpeg() (+2 more)

### Community 9 - "Community 9"
Cohesion: 0.43
Nodes (6): initSmartChat(), appendBotBubble(), appendUserBubble(), formatTime(), scrollToBottom(), showTypingIndicator()

### Community 10 - "Community 10"
Cohesion: 0.39
Nodes (6): completeRehabSet(), getCompletedMap(), markExerciseCompletedToday(), skipRehabRest(), startRehabRest(), TOTAL_SETS

### Community 11 - "Community 11"
Cohesion: 0.48
Nodes (5): addExerciseVideoRow(), openForm(), removeExerciseVideoRow(), renderExistingVideos(), toggleRowVideoInput()

### Community 12 - "Community 12"
Cohesion: 0.43
Nodes (5): slideLeftToRight(), startAuto(), stepAmount(), stopAuto(), tickAuto()

### Community 13 - "Community 13"
Cohesion: 0.47
Nodes (5): check_duplicate_registration(), normalize_email_for_uniqueness(), normalize_saudi_phone(), PDO, validate_registration_fields()

### Community 15 - "Community 15"
Cohesion: 0.40
Nodes (4): baseTotal, fee, radios, totalEl

### Community 17 - "Community 17"
Cohesion: 0.83
Nodes (3): addProduct(), editProduct(), renderExistingGallery()

### Community 20 - "Community 20"
Cohesion: 0.67
Nodes (3): confirm_appointment_booking(), is_valid_booking_payment_method(), PDO

## Knowledge Gaps
- **5 isolated node(s):** `TOTAL_SETS`, `baseTotal`, `fee`, `radios`, `totalEl`
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 176 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **111 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `get_client_ip()` connect `Community 0` to `Community 1`, `Community 2`?**
  _High betweenness centrality (0.022) - this node is a cross-community bridge._
- **Why does `db()` connect `Community 0` to `Community 1`, `Community 2`?**
  _High betweenness centrality (0.018) - this node is a cross-community bridge._
- **Why does `log_admin_action()` connect `Community 2` to `Community 0`?**
  _High betweenness centrality (0.014) - this node is a cross-community bridge._
- **Are the 11 inferred relationships involving `db()` (e.g. with `get_linked_therapist_id()` and `log_admin_action()`) actually correct?**
  _`db()` has 11 INFERRED edges - model-reasoned connections that need verification._
- **Are the 6 inferred relationships involving `track_user_activity()` (e.g. with `db()` and `current_role()`) actually correct?**
  _`track_user_activity()` has 6 INFERRED edges - model-reasoned connections that need verification._
- **Are the 6 inferred relationships involving `current_user_id()` (e.g. with `get_linked_therapist_id()` and `log_admin_action()`) actually correct?**
  _`current_user_id()` has 6 INFERRED edges - model-reasoned connections that need verification._
- **Are the 6 inferred relationships involving `get_client_ip()` (e.g. with `log_admin_action()` and `track_booking_funnel_step()`) actually correct?**
  _`get_client_ip()` has 6 INFERRED edges - model-reasoned connections that need verification._