import subprocess
import os

erd_html = """<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body {
    background: #ffffff;
    font-family: 'Tahoma', 'Segoe UI', Arial, sans-serif;
    padding: 20px;
    display: flex;
    justify-content: center;
    align-items: center;
  }
  svg {
    background: #ffffff;
    border: 1px solid #d1d5db;
    border-radius: 6px;
  }
  .entity-header {
    fill: #1e1b4b;
    font-weight: bold;
    font-size: 13px;
    letter-spacing: 0.5px;
  }
  .entity-title {
    fill: #ffffff;
    font-weight: bold;
    font-size: 12px;
  }
  .entity-body {
    fill: #f9fafb;
    stroke: #374151;
    stroke-width: 1.5;
  }
  .attr-row {
    font-size: 11px;
    fill: #111827;
  }
  .key-pk {
    fill: #000000;
    font-weight: bold;
    font-size: 10px;
  }
  .key-fk {
    fill: #374151;
    font-weight: bold;
    font-size: 10px;
  }
  .data-type {
    fill: #6b7280;
    font-size: 10px;
    font-style: italic;
  }
  .rel-line {
    stroke: #1f2937;
    stroke-width: 1.5;
    fill: none;
  }
  .rel-text {
    font-size: 9.5px;
    fill: #111827;
    font-weight: bold;
    background: #ffffff;
  }
</style>
</head>
<body>
<svg width="1160" height="720" viewBox="0 0 1160 720">
  <defs>
    <marker id="arrow" viewBox="0 0 10 10" refX="6" refY="5" markerWidth="6" markerHeight="6" orient="auto-start-reverse">
      <path d="M 0 1 L 10 5 L 0 9 z" fill="#1f2937" />
    </marker>
    <marker id="crow" viewBox="0 0 10 10" refX="8" refY="5" markerWidth="6" markerHeight="6" orient="auto-start-reverse">
      <path d="M 0 0 L 8 5 L 0 10 M 8 0 L 8 10" fill="none" stroke="#1f2937" stroke-width="1.5" />
    </marker>
  </defs>

  <!-- DIAGRAM HEADER TITLE -->
  <text x="580" y="30" text-anchor="middle" font-size="16" font-weight="bold" fill="#000000">DJANGO SPARK SL – ENTITY-RELATIONSHIP DIAGRAM (ERD)</text>
  <text x="580" y="48" text-anchor="middle" font-size="11" fill="#4b5563">Relational Database Model (PostgreSQL 17 / SQLite 3) • 3NF Normalized Schema</text>

  <!-- ── RELATIONSHIP LINES (Rendered first so entity boxes sit on top) ── -->

  <!-- users to event_registrations (1..N) -->
  <path d="M 570 330 L 750 330" class="rel-line" marker-end="url(#arrow)" />
  <rect x="620" y="318" width="80" height="18" fill="#ffffff" stroke="#9ca3af" rx="3"/>
  <text x="660" y="331" text-anchor="middle" class="rel-text">1 : N (registers)</text>

  <!-- events to event_registrations (1..N) -->
  <path d="M 850 205 L 850 250" class="rel-line" marker-end="url(#arrow)" />
  <rect x="800" y="215" width="100" height="18" fill="#ffffff" stroke="#9ca3af" rx="3"/>
  <text x="850" y="228" text-anchor="middle" class="rel-text">1 : N (has bookings)</text>

  <!-- users to events (1..N creates) -->
  <path d="M 570 280 L 680 280 L 680 120 L 750 120" class="rel-line" marker-end="url(#arrow)" />
  <rect x="640" y="145" width="80" height="18" fill="#ffffff" stroke="#9ca3af" rx="3"/>
  <text x="680" y="158" text-anchor="middle" class="rel-text">1 : N (creates)</text>

  <!-- users to user_progress (1..N) -->
  <path d="M 480 440 L 480 500" class="rel-line" marker-end="url(#arrow)" />
  <rect x="435" y="460" width="90" height="18" fill="#ffffff" stroke="#9ca3af" rx="3"/>
  <text x="480" y="473" text-anchor="middle" class="rel-text">1 : N (completes)</text>

  <!-- resources to user_progress (1..N) -->
  <path d="M 750 565 L 590 565" class="rel-line" marker-end="url(#arrow)" />
  <rect x="630" y="553" width="85" height="18" fill="#ffffff" stroke="#9ca3af" rx="3"/>
  <text x="672" y="566" text-anchor="middle" class="rel-text">1 : N (tracks)</text>

  <!-- users to forum_topics (1..N) -->
  <path d="M 370 290 L 260 290 L 260 170" class="rel-line" marker-end="url(#arrow)" />
  <rect x="220" y="220" width="80" height="18" fill="#ffffff" stroke="#9ca3af" rx="3"/>
  <text x="260" y="233" text-anchor="middle" class="rel-text">1 : N (authors)</text>

  <!-- forum_topics to forum_replies (1..N) -->
  <path d="M 160 170 L 160 240" class="rel-line" marker-end="url(#arrow)" />
  <rect x="110" y="195" width="100" height="18" fill="#ffffff" stroke="#9ca3af" rx="3"/>
  <text x="160" y="208" text-anchor="middle" class="rel-text">1 : N (has replies)</text>

  <!-- users to forum_replies (1..N) -->
  <path d="M 370 330 L 270 330" class="rel-line" marker-end="url(#arrow)" />
  <rect x="285" y="318" width="70" height="18" fill="#ffffff" stroke="#9ca3af" rx="3"/>
  <text x="320" y="331" text-anchor="middle" class="rel-text">1 : N (replies)</text>

  <!-- users to mentorship_requests (1..N mentee / mentor) -->
  <path d="M 390 440 L 390 510 L 290 510 L 290 550" class="rel-line" marker-end="url(#arrow)" />
  <rect x="305" y="515" width="105" height="18" fill="#ffffff" stroke="#9ca3af" rx="3"/>
  <text x="357" y="528" text-anchor="middle" class="rel-text">1 : N (pairs users)</text>

  <!-- users to projects (1..N showcases) -->
  <path d="M 570 380 L 670 380 L 670 420 L 750 420" class="rel-line" marker-end="url(#arrow)" />
  <rect x="630" y="410" width="85" height="18" fill="#ffffff" stroke="#9ca3af" rx="3"/>
  <text x="672" y="423" text-anchor="middle" class="rel-text">1 : N (showcases)</text>


  <!-- ── 1. USERS (CENTRAL ENTITY) ── -->
  <g transform="translate(370, 240)">
    <rect width="200" height="200" rx="5" class="entity-body" />
    <path d="M 0 0 L 200 0 L 200 28 L 0 28 Z" fill="#111827" rx="5" />
    <text x="100" y="19" text-anchor="middle" class="entity-title">USERS</text>
    
    <text x="12" y="46" class="key-pk">PK</text><text x="38" y="46" class="data-type">int</text><text x="80" y="46" class="attr-row">id</text>
    <text x="38" y="64" class="data-type">varchar</text><text x="80" y="64" class="attr-row">username</text>
    <text x="38" y="82" class="data-type">varchar</text><text x="80" y="82" class="attr-row">email</text>
    <text x="38" y="100" class="data-type">varchar</text><text x="80" y="100" class="attr-row">password</text>
    <text x="38" y="118" class="data-type">varchar</text><text x="80" y="118" class="attr-row">full_name</text>
    <text x="38" y="136" class="data-type">varchar</text><text x="80" y="136" class="attr-row">role</text>
    <text x="38" y="154" class="data-type">varchar</text><text x="80" y="154" class="attr-row">avatar</text>
    <text x="38" y="172" class="data-type">text</text><text x="80" y="172" class="attr-row">bio</text>
    <text x="38" y="190" class="data-type">timestamp</text><text x="80" y="190" class="attr-row">created_at</text>
  </g>

  <!-- ── 2. EVENTS ── -->
  <g transform="translate(750, 60)">
    <rect width="200" height="145" rx="5" class="entity-body" />
    <path d="M 0 0 L 200 0 L 200 28 L 0 28 Z" fill="#111827" />
    <text x="100" y="19" text-anchor="middle" class="entity-title">EVENTS</text>

    <text x="12" y="46" class="key-pk">PK</text><text x="38" y="46" class="data-type">int</text><text x="80" y="46" class="attr-row">id</text>
    <text x="38" y="64" class="data-type">varchar</text><text x="80" y="64" class="attr-row">title</text>
    <text x="38" y="82" class="data-type">varchar</text><text x="80" y="82" class="attr-row">category</text>
    <text x="38" y="100" class="data-type">timestamp</text><text x="80" y="100" class="attr-row">event_date</text>
    <text x="38" y="118" class="data-type">int</text><text x="80" y="118" class="attr-row">capacity</text>
    <text x="12" y="136" class="key-fk">FK</text><text x="38" y="136" class="data-type">int</text><text x="80" y="136" class="attr-row">created_by</text>
  </g>

  <!-- ── 3. EVENT_REGISTRATIONS ── -->
  <g transform="translate(750, 250)">
    <rect width="200" height="130" rx="5" class="entity-body" />
    <path d="M 0 0 L 200 0 L 200 28 L 0 28 Z" fill="#111827" />
    <text x="100" y="19" text-anchor="middle" class="entity-title">EVENT_REGISTRATIONS</text>

    <text x="12" y="46" class="key-pk">PK</text><text x="38" y="46" class="data-type">int</text><text x="80" y="46" class="attr-row">id</text>
    <text x="12" y="66" class="key-fk">FK</text><text x="38" y="66" class="data-type">int</text><text x="80" y="66" class="attr-row">event_id</text>
    <text x="12" y="86" class="key-fk">FK</text><text x="38" y="86" class="data-type">int</text><text x="80" y="86" class="attr-row">user_id</text>
    <text x="38" y="106" class="data-type">varchar</text><text x="80" y="106" class="attr-row">status</text>
    <text x="38" y="122" class="data-type">timestamp</text><text x="80" y="122" class="attr-row">registered_at</text>
  </g>

  <!-- ── 4. RESOURCES ── -->
  <g transform="translate(750, 480)">
    <rect width="200" height="145" rx="5" class="entity-body" />
    <path d="M 0 0 L 200 0 L 200 28 L 0 28 Z" fill="#111827" />
    <text x="100" y="19" text-anchor="middle" class="entity-title">RESOURCES</text>

    <text x="12" y="46" class="key-pk">PK</text><text x="38" y="46" class="data-type">int</text><text x="80" y="46" class="attr-row">id</text>
    <text x="38" y="66" class="data-type">varchar</text><text x="80" y="66" class="attr-row">title</text>
    <text x="38" y="86" class="data-type">varchar</text><text x="80" y="86" class="attr-row">category</text>
    <text x="38" y="106" class="data-type">varchar</text><text x="80" y="106" class="attr-row">resource_type</text>
    <text x="38" y="124" class="data-type">varchar</text><text x="80" y="124" class="attr-row">link_url</text>
    <text x="38" y="140" class="data-type">varchar</text><text x="80" y="140" class="attr-row">difficulty</text>
  </g>

  <!-- ── 5. USER_PROGRESS ── -->
  <g transform="translate(390, 500)">
    <rect width="200" height="110" rx="5" class="entity-body" />
    <path d="M 0 0 L 200 0 L 200 28 L 0 28 Z" fill="#111827" />
    <text x="100" y="19" text-anchor="middle" class="entity-title">USER_PROGRESS</text>

    <text x="12" y="46" class="key-pk">PK</text><text x="38" y="46" class="data-type">int</text><text x="80" y="46" class="attr-row">id</text>
    <text x="12" y="66" class="key-fk">FK</text><text x="38" y="66" class="data-type">int</text><text x="80" y="66" class="attr-row">user_id</text>
    <text x="12" y="86" class="key-fk">FK</text><text x="38" y="86" class="data-type">int</text><text x="80" y="86" class="attr-row">resource_id</text>
    <text x="38" y="104" class="data-type">timestamp</text><text x="80" y="104" class="attr-row">completed_at</text>
  </g>

  <!-- ── 6. FORUM_TOPICS ── -->
  <g transform="translate(60, 60)">
    <rect width="210" height="110" rx="5" class="entity-body" />
    <path d="M 0 0 L 210 0 L 210 28 L 0 28 Z" fill="#111827" />
    <text x="105" y="19" text-anchor="middle" class="entity-title">FORUM_TOPICS</text>

    <text x="12" y="46" class="key-pk">PK</text><text x="38" y="46" class="data-type">int</text><text x="80" y="46" class="attr-row">id</text>
    <text x="12" y="64" class="key-fk">FK</text><text x="38" y="64" class="data-type">int</text><text x="80" y="64" class="attr-row">user_id</text>
    <text x="38" y="82" class="data-type">varchar</text><text x="80" y="82" class="attr-row">title</text>
    <text x="38" y="100" class="data-type">int</text><text x="80" y="100" class="attr-row">views</text>
  </g>

  <!-- ── 7. FORUM_REPLIES ── -->
  <g transform="translate(60, 240)">
    <rect width="210" height="120" rx="5" class="entity-body" />
    <path d="M 0 0 L 210 0 L 210 28 L 0 28 Z" fill="#111827" />
    <text x="105" y="19" text-anchor="middle" class="entity-title">FORUM_REPLIES</text>

    <text x="12" y="46" class="key-pk">PK</text><text x="38" y="46" class="data-type">int</text><text x="80" y="46" class="attr-row">id</text>
    <text x="12" y="66" class="key-fk">FK</text><text x="38" y="66" class="data-type">int</text><text x="80" y="66" class="attr-row">topic_id</text>
    <text x="12" y="86" class="key-fk">FK</text><text x="38" y="86" class="data-type">int</text><text x="80" y="86" class="attr-row">user_id</text>
    <text x="38" y="104" class="data-type">text</text><text x="80" y="104" class="attr-row">content</text>
  </g>

  <!-- ── 8. MENTORSHIP_REQUESTS ── -->
  <g transform="translate(60, 480)">
    <rect width="210" height="145" rx="5" class="entity-body" />
    <path d="M 0 0 L 210 0 L 210 28 L 0 28 Z" fill="#111827" />
    <text x="105" y="19" text-anchor="middle" class="entity-title">MENTORSHIP_REQUESTS</text>

    <text x="12" y="46" class="key-pk">PK</text><text x="38" y="46" class="data-type">int</text><text x="80" y="46" class="attr-row">id</text>
    <text x="12" y="66" class="key-fk">FK</text><text x="38" y="66" class="data-type">int</text><text x="80" y="66" class="attr-row">member_id</text>
    <text x="12" y="86" class="key-fk">FK</text><text x="38" y="86" class="data-type">int</text><text x="80" y="86" class="attr-row">mentor_id</text>
    <text x="38" y="106" class="data-type">varchar</text><text x="80" y="106" class="attr-row">topic</text>
    <text x="38" y="124" class="data-type">varchar</text><text x="80" y="124" class="attr-row">status</text>
    <text x="38" y="140" class="data-type">timestamp</text><text x="80" y="140" class="attr-row">created_at</text>
  </g>

  <!-- ── 9. PROJECTS (PORTFOLIO SHOWCASE) ── -->
  <g transform="translate(970, 240)">
    <rect width="180" height="145" rx="5" class="entity-body" />
    <path d="M 0 0 L 180 0 L 180 28 L 0 28 Z" fill="#111827" />
    <text x="90" y="19" text-anchor="middle" class="entity-title">PROJECTS</text>

    <text x="12" y="46" class="key-pk">PK</text><text x="38" y="46" class="data-type">int</text><text x="80" y="46" class="attr-row">id</text>
    <text x="38" y="66" class="data-type">varchar</text><text x="80" y="66" class="attr-row">title</text>
    <text x="38" y="86" class="data-type">varchar</text><text x="80" y="86" class="attr-row">category</text>
    <text x="38" y="106" class="data-type">varchar</text><text x="80" y="106" class="attr-row">status</text>
    <text x="12" y="124" class="key-fk">FK</text><text x="38" y="124" class="data-type">int</text><text x="80" y="124" class="attr-row">created_by</text>
    <text x="38" y="140" class="data-type">timestamp</text><text x="80" y="140" class="attr-row">created_at</text>
  </g>

  <!-- LEGEND BOX -->
  <g transform="translate(970, 60)">
    <rect width="160" height="120" rx="4" fill="#ffffff" stroke="#9ca3af" stroke-width="1" />
    <text x="80" y="20" text-anchor="middle" font-weight="bold" font-size="11" fill="#000000">SCHEMA LEGEND</text>
    <text x="15" y="42" class="key-pk">PK</text><text x="40" y="42" font-size="10" fill="#374151">Primary Key</text>
    <text x="15" y="62" class="key-fk">FK</text><text x="40" y="62" font-size="10" fill="#374151">Foreign Key</text>
    <line x1="15" y1="82" x2="45" y2="82" stroke="#1f2937" stroke-width="1.5" marker-end="url(#arrow)" />
    <text x="55" y="85" font-size="10" fill="#374151">1 : N Relation</text>
    <text x="15" y="106" font-size="9.5" fill="#6b7280">Cascade on Delete</text>
  </g>

</svg>
</body>
</html>
"""

workflow_html = """<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body {
    background: #ffffff;
    font-family: 'Tahoma', 'Segoe UI', Arial, sans-serif;
    padding: 20px;
    display: flex;
    justify-content: center;
    align-items: center;
  }
  svg {
    background: #ffffff;
    border: 1px solid #d1d5db;
    border-radius: 6px;
  }
  .box-title {
    font-weight: bold;
    font-size: 11px;
    fill: #ffffff;
  }
  .box-desc {
    font-size: 10px;
    fill: #111827;
  }
  .arrow-line {
    stroke: #1f2937;
    stroke-width: 1.5;
    fill: none;
  }
  .flow-label {
    font-size: 9.5px;
    fill: #111827;
    font-weight: bold;
  }
</style>
</head>
<body>
<svg width="1160" height="520" viewBox="0 0 1160 520">
  <defs>
    <marker id="wf-arrow" viewBox="0 0 10 10" refX="6" refY="5" markerWidth="6" markerHeight="6" orient="auto-start-reverse">
      <path d="M 0 1 L 10 5 L 0 9 z" fill="#1f2937" />
    </marker>
  </defs>

  <!-- TITLE -->
  <text x="580" y="30" text-anchor="middle" font-size="16" font-weight="bold" fill="#000000">DJANGO SPARK SL – MAIN OPERATIONAL WORKFLOWS</text>
  <text x="580" y="48" text-anchor="middle" font-size="11" fill="#4b5563">End-to-End System Execution Flow: Authentication, Role Dispatch, and Functional Lifecycles</text>

  <!-- STEP 1: GUEST / VISITOR -->
  <g transform="translate(40, 80)">
    <rect width="180" height="80" rx="5" fill="#f9fafb" stroke="#374151" stroke-width="1.5" />
    <path d="M 0 0 L 180 0 L 180 24 L 0 24 Z" fill="#111827" />
    <text x="90" y="16" text-anchor="middle" class="box-title">1. VISITOR ONBOARDING</text>
    <text x="90" y="44" text-anchor="middle" class="box-desc">Landing Page (index.php)</text>
    <text x="90" y="60" text-anchor="middle" class="box-desc">Browse Workshops &amp; Library</text>
  </g>

  <!-- ARROW 1 -> 2 -->
  <path d="M 220 120 L 270 120" class="arrow-line" marker-end="url(#wf-arrow)" />
  <text x="245" y="113" text-anchor="middle" class="flow-label">Register</text>

  <!-- STEP 2: REGISTRATION & AUTH -->
  <g transform="translate(270, 80)">
    <rect width="190" height="80" rx="5" fill="#f9fafb" stroke="#374151" stroke-width="1.5" />
    <path d="M 0 0 L 190 0 L 190 24 L 0 24 Z" fill="#111827" />
    <text x="95" y="16" text-anchor="middle" class="box-title">2. AUTHENTICATION GATE</text>
    <text x="95" y="44" text-anchor="middle" class="box-desc">Bcrypt Hash (cost 10)</text>
    <text x="95" y="60" text-anchor="middle" class="box-desc">session_regenerate_id(true)</text>
  </g>

  <!-- ARROW 2 -> ROLE DISPATCH -->
  <path d="M 460 120 L 520 120" class="arrow-line" marker-end="url(#wf-arrow)" />
  <text x="490" y="113" text-anchor="middle" class="flow-label">Verified</text>

  <!-- STEP 3: ROLE-BASED DISPATCH -->
  <g transform="translate(520, 80)">
    <polygon points="90,0 180,45 90,90 0,45" fill="#f3f4f6" stroke="#111827" stroke-width="1.5" />
    <text x="90" y="42" text-anchor="middle" font-size="11" font-weight="bold" fill="#000000">ROLE CHECK</text>
    <text x="90" y="56" text-anchor="middle" font-size="9" fill="#4b5563">RBAC Guard</text>
  </g>

  <!-- PATH A: MEMBER (UPPER LANE) -->
  <path d="M 610 80 L 610 60 L 730 60 L 730 80" class="arrow-line" marker-end="url(#wf-arrow)" />
  <rect x="635" y="48" width="70" height="16" fill="#ffffff" stroke="#9ca3af" rx="2" />
  <text x="670" y="60" text-anchor="middle" class="flow-label">role=member</text>

  <g transform="translate(730, 80)">
    <rect width="390" height="100" rx="5" fill="#f9fafb" stroke="#374151" stroke-width="1.5" />
    <path d="M 0 0 L 390 0 L 390 24 L 0 24 Z" fill="#111827" />
    <text x="195" y="16" text-anchor="middle" class="box-title">MEMBER WORKFLOW (dashboard.php)</text>
    
    <text x="15" y="46" font-size="10" font-weight="bold" fill="#000000">Workshop RSVP:</text>
    <text x="110" y="46" class="box-desc">Check seat capacity &gt; 1-click booking &gt; Status 'registered'</text>
    
    <text x="15" y="66" font-size="10" font-weight="bold" fill="#000000">Learning Progress:</text>
    <text x="118" y="66" class="box-desc">Study tutorial &gt; Mark Done &gt; Progress meter % updates</text>
    
    <text x="15" y="86" font-size="10" font-weight="bold" fill="#000000">Mentorship:</text>
    <text x="85" y="86" class="box-desc">Select technical mentor &gt; Submit inquiry as 'pending'</text>
  </g>

  <!-- PATH B: MENTOR (MIDDLE LANE) -->
  <path d="M 610 125 L 670 125 L 670 230 L 730 230" class="arrow-line" marker-end="url(#wf-arrow)" />
  <rect x="635" y="170" width="70" height="16" fill="#ffffff" stroke="#9ca3af" rx="2" />
  <text x="670" y="182" text-anchor="middle" class="flow-label">role=mentor</text>

  <g transform="translate(730, 210)">
    <rect width="390" height="85" rx="5" fill="#f9fafb" stroke="#374151" stroke-width="1.5" />
    <path d="M 0 0 L 390 0 L 390 24 L 0 24 Z" fill="#111827" />
    <text x="195" y="16" text-anchor="middle" class="box-title">MENTOR WORKFLOW (mentorship.php)</text>
    <text x="15" y="46" font-size="10" font-weight="bold" fill="#000000">Inquiries Queue:</text>
    <text x="115" y="46" class="box-desc">Review incoming mentee requests &amp; coding challenge</text>
    <text x="15" y="66" font-size="10" font-weight="bold" fill="#000000">Pairing Lifecycle:</text>
    <text x="115" y="66" class="box-desc">Update status: 'accepted' &gt; Active guidance &gt; 'completed'</text>
  </g>

  <!-- PATH C: ADMIN (LOWER LANE) -->
  <path d="M 565 170 L 565 360 L 730 360" class="arrow-line" marker-end="url(#wf-arrow)" />
  <rect x="585" y="348" width="65" height="16" fill="#ffffff" stroke="#9ca3af" rx="2" />
  <text x="617" y="360" text-anchor="middle" class="flow-label">role=admin</text>

  <g transform="translate(730, 320)">
    <rect width="390" height="95" rx="5" fill="#f9fafb" stroke="#374151" stroke-width="1.5" />
    <path d="M 0 0 L 390 0 L 390 24 L 0 24 Z" fill="#111827" />
    <text x="195" y="16" text-anchor="middle" class="box-title">ADMINISTRATIVE WORKFLOW (admin.php)</text>
    <text x="15" y="46" font-size="10" font-weight="bold" fill="#000000">User Management:</text>
    <text x="125" y="46" class="box-desc">Promote role to mentor/admin, demote, or purge accounts</text>
    <text x="15" y="66" font-size="10" font-weight="bold" fill="#000000">Content Publishing:</text>
    <text x="125" y="66" class="box-desc">Create bootcamps with capacity &amp; post learning tutorials</text>
    <text x="15" y="86" font-size="10" font-weight="bold" fill="#000000">Analytics Audit:</text>
    <text x="105" y="86" class="box-desc">Aggregate KPIs and print official chapter audit report</text>
  </g>

  <!-- SUMMARY FOOTER FLOW -->
  <rect x="40" y="440" width="1080" height="50" rx="5" fill="#f3f4f6" stroke="#9ca3af" stroke-width="1" />
  <text x="580" y="462" text-anchor="middle" font-size="11" font-weight="bold" fill="#000000">CROSS-MODULE DATA PERSISTENCE &amp; AUDIT TRAIL</text>
  <text x="580" y="478" text-anchor="middle" font-size="10" fill="#4b5563">All transactions commit to PostgreSQL 17 (failover SQLite 3) with referential foreign keys and ON DELETE CASCADE constraints</text>
</svg>
</body>
</html>
"""

with open("assets/erd_diagram.html", "w", encoding="utf-8") as f:
    f.write(erd_html)

with open("assets/workflow_diagram.html", "w", encoding="utf-8") as f:
    f.write(workflow_html)

print("HTML_DIAGRAMS_CREATED")

# Render to PNG using headless Chrome
chrome_path = r'C:\Program Files\Google\Chrome\Application\chrome.exe'
erd_out = os.path.abspath(r'assets\erd_diagram.png')
wf_out = os.path.abspath(r'assets\workflow_diagram.png')

cmd_erd = [
    chrome_path, '--headless=new', '--no-sandbox', '--disable-gpu',
    '--hide-scrollbars', '--window-size=1200,760',
    f'--screenshot={erd_out}',
    os.path.abspath('assets/erd_diagram.html')
]
subprocess.run(cmd_erd, check=True)

cmd_wf = [
    chrome_path, '--headless=new', '--no-sandbox', '--disable-gpu',
    '--hide-scrollbars', '--window-size=1200,560',
    f'--screenshot={wf_out}',
    os.path.abspath('assets/workflow_diagram.html')
]
subprocess.run(cmd_wf, check=True)

print("ERD_PNG_EXISTS:", os.path.exists(erd_out), os.path.getsize(erd_out))
print("WF_PNG_EXISTS:", os.path.exists(wf_out), os.path.getsize(wf_out))
