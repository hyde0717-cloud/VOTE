<?php
/**
 * 假資料層（尚未連接資料庫）
 *
 * - 每筆資料的欄位名稱與 docs/schema.sql 相同，之後改接資料庫時，
 *   只需把本檔的函式內容換成 PDO 查詢，頁面程式不需要修改。
 * - 日期以「相對現在」產生，不論哪天執行，投票都會維持進行中／即將開始／已結束的狀態。
 * - 執行期間新增的資料（註冊、投票、後台修改）暫存在 Session，關閉瀏覽器即消失。
 *
 * ⚠️ 僅供本機練習，不可上線：以下帳號密碼公開寫在程式碼中，任何人都能登入。
 *    改接資料庫時，請刪除本檔的帳號密碼，改用 password_hash() 產生的雜湊存入資料庫。
 *
 * 示範帳號（帳號／密碼）：
 *   admin       / admin123   管理者
 *   teacher_lin / demo1234   管理者
 *   ming2026    / member123  一般會員（小明）
 *   spam_bot01  / demo1234   已停權會員（用來測試「此帳號已停用」）
 */
declare(strict_types=1);

// ⚠️ 僅供本機練習，不可上線：示範帳號的明文密碼（未列出的帳號使用 MOCK_DEMO_PASSWORD）
const MOCK_DEMO_PASSWORD = 'demo1234';
const MOCK_DEMO_PASSWORDS = [
    'admin'    => 'admin123',
    'ming2026' => 'member123',
];

/** 產生相對現在的時間字串，例如 mock_time('-3 days', '09:00') */
function mock_time(string $relative, ?string $clock = null): string
{
    $ts = strtotime($relative);
    if ($clock !== null) {
        $ts = strtotime(date('Y-m-d', $ts) . ' ' . $clock);
    }
    return date('Y-m-d H:i:00', $ts);  // 取整到分鐘，與 datetime-local 欄位的精度一致
}

/** Session 中的暫存資料（取參考，可直接修改） */
function &mock_store(): array
{
    $_SESSION['mock'] ??= [
        'users_new'    => [],
        'users_patch'  => [],
        'polls_new'    => [],
        'polls_patch'  => [],
        'options'      => [],   // poll_id => 修改後的選項列
        'votes'        => [],
        'logs'         => [],
        'login_attempts' => [],
    ];
    return $_SESSION['mock'];
}

/* =====================================================================
   基本假資料
   ===================================================================== */

/** ⚠️ 僅供本機練習，不可上線：示範帳號（密碼見檔案開頭說明） */
function mock_base_users(): array
{
    static $users = null;
    return $users ??= [
        1 => [
            'id' => 1, 'username' => 'admin', 'email' => 'admin@example.com', 'password_hash' => null,
            'display_name' => 'Admin', 'role' => 'admin', 'status' => 'active',
            'last_login_at' => mock_time('-6 hours'), 'created_at' => mock_time('-94 days', '10:00'), 'updated_at' => mock_time('-94 days', '10:00'),
        ],
        2 => [
            'id' => 2, 'username' => 'teacher_lin', 'email' => 'lin@example.com', 'password_hash' => null,
            'display_name' => '林老師', 'role' => 'admin', 'status' => 'active',
            'last_login_at' => mock_time('-2 days', '21:10'), 'created_at' => mock_time('-92 days', '14:30'), 'updated_at' => mock_time('-92 days', '14:30'),
        ],
        15 => [
            'id' => 15, 'username' => 'ming2026', 'email' => 'ming@example.com', 'password_hash' => null,
            'display_name' => '小明', 'role' => 'member', 'status' => 'active',
            'last_login_at' => mock_time('-5 hours'), 'created_at' => mock_time('-50 days', '19:20'), 'updated_at' => mock_time('-50 days', '19:20'),
        ],
        351 => [
            'id' => 351, 'username' => 'spam_bot01', 'email' => 'bot01@example.net', 'password_hash' => null,
            'display_name' => 'aaa', 'role' => 'member', 'status' => 'disabled',
            'last_login_at' => mock_time('-2 days', '15:30'), 'created_at' => mock_time('-2 days', '15:20'), 'updated_at' => mock_time('-2 days', '15:48'),
        ],
    ];
}

function mock_base_polls(): array
{
    static $polls = null;
    return $polls ??= [
        1 => [
            'id' => 1, 'title' => '午餐吃什麼？',
            'description' => "辦公室每週五統一訂餐，請選出你最想吃的午餐，得票最高的店家就是下週五的午餐！",
            'cover_image' => null, 'vote_mode' => 'guest', 'choice_type' => 'single', 'max_choices' => 1,
            'result_visibility' => 'after_vote', 'guest_ip_limit' => 3, 'status' => 'published',
            'start_at' => mock_time('-3 days', '09:00'), 'end_at' => mock_time('+6 days', '18:00'), 'voter_count' => 128,
            'published_at' => mock_time('-3 days', '08:50'), 'created_by' => 1, 'updated_by' => 1,
            'created_at' => mock_time('-4 days', '16:00'), 'updated_at' => mock_time('-1 day', '17:05'), 'deleted_at' => null,
        ],
        2 => [
            'id' => 2, 'title' => '2027 社團旅遊地點票選',
            'description' => "明年春季社團旅遊預計兩天一夜，請選出你最想去的地點（最多 3 個），將依得票數排出前兩名再做詳細規劃。",
            'cover_image' => null, 'vote_mode' => 'member', 'choice_type' => 'multiple', 'max_choices' => 3,
            'result_visibility' => 'after_vote', 'guest_ip_limit' => 0, 'status' => 'published',
            'start_at' => mock_time('-6 days', '09:00'), 'end_at' => mock_time('+20 hours'), 'voter_count' => 45,
            'published_at' => mock_time('-6 days', '08:30'), 'created_by' => 1, 'updated_by' => 1,
            'created_at' => mock_time('-7 days', '16:20'), 'updated_at' => mock_time('-7 days', '16:20'), 'deleted_at' => null,
        ],
        3 => [
            'id' => 3, 'title' => '你最喜歡哪個季節？', 'description' => '輕鬆小調查，選出你心中最棒的季節吧！',
            'cover_image' => null, 'vote_mode' => 'guest', 'choice_type' => 'single', 'max_choices' => 1,
            'result_visibility' => 'always', 'guest_ip_limit' => 3, 'status' => 'published',
            'start_at' => mock_time('-3 days', '00:00'), 'end_at' => mock_time('+16 days', '23:59'), 'voter_count' => 302,
            'published_at' => mock_time('-3 days', '00:00'), 'created_by' => 2, 'updated_by' => 2,
            'created_at' => mock_time('-5 days', '10:00'), 'updated_at' => mock_time('-5 days', '10:00'), 'deleted_at' => null,
        ],
        4 => [
            'id' => 4, 'title' => '年終尾牙表演節目',
            'description' => '今年尾牙每個部門要出一個表演，請大家選出最想看的節目類型，一人限投一票。',
            'cover_image' => null, 'vote_mode' => 'member', 'choice_type' => 'single', 'max_choices' => 1,
            'result_visibility' => 'after_end', 'guest_ip_limit' => 0, 'status' => 'published',
            'start_at' => mock_time('-3 days', '09:00'), 'end_at' => mock_time('+11 days', '18:00'), 'voter_count' => 87,
            'published_at' => mock_time('-5 hours'), 'created_by' => 1, 'updated_by' => 1,
            'created_at' => mock_time('-4 days', '11:00'), 'updated_at' => mock_time('-5 hours'), 'deleted_at' => null,
        ],
        5 => [
            'id' => 5, 'title' => '新年度社團 Logo 設計票選', 'description' => '設計組提出四款 Logo，請選出最能代表社團的一款。',
            'cover_image' => null, 'vote_mode' => 'guest', 'choice_type' => 'single', 'max_choices' => 1,
            'result_visibility' => 'after_end', 'guest_ip_limit' => 3, 'status' => 'published',
            'start_at' => mock_time('+8 days', '09:00'), 'end_at' => mock_time('+22 days', '18:00'), 'voter_count' => 0,
            'published_at' => mock_time('-1 day', '11:30'), 'created_by' => 1, 'updated_by' => 1,
            'created_at' => mock_time('-1 day', '11:20'), 'updated_at' => mock_time('-1 day', '11:30'), 'deleted_at' => null,
        ],
        6 => [
            'id' => 6, 'title' => '期末報告主題投票', 'description' => '請選出期末小組報告的共同主題。',
            'cover_image' => null, 'vote_mode' => 'member', 'choice_type' => 'single', 'max_choices' => 1,
            'result_visibility' => 'always', 'guest_ip_limit' => 0, 'status' => 'published',
            'start_at' => mock_time('-20 days', '09:00'), 'end_at' => mock_time('-4 days', '23:59'), 'voter_count' => 64,
            'published_at' => mock_time('-20 days', '08:00'), 'created_by' => 2, 'updated_by' => 2,
            'created_at' => mock_time('-21 days', '15:00'), 'updated_at' => mock_time('-21 days', '15:00'), 'deleted_at' => null,
        ],
        7 => [
            'id' => 7, 'title' => '社團迎新活動日期', 'description' => '請選出你可以參加的迎新日期。',
            'cover_image' => null, 'vote_mode' => 'guest', 'choice_type' => 'single', 'max_choices' => 1,
            'result_visibility' => 'always', 'guest_ip_limit' => 3, 'status' => 'unpublished',
            'start_at' => mock_time('-70 days', '09:00'), 'end_at' => mock_time('-55 days', '18:00'), 'voter_count' => 76,
            'published_at' => mock_time('-70 days', '08:00'), 'created_by' => 2, 'updated_by' => 2,
            'created_at' => mock_time('-71 days', '13:00'), 'updated_at' => mock_time('-3 days', '10:00'), 'deleted_at' => null,
        ],
        8 => [
            'id' => 8, 'title' => '下學期社課時段調查', 'description' => '下學期社課預計每週一次，請勾選你方便的時段（最多 2 個）。',
            'cover_image' => null, 'vote_mode' => 'member', 'choice_type' => 'multiple', 'max_choices' => 2,
            'result_visibility' => 'after_vote', 'guest_ip_limit' => 0, 'status' => 'draft',
            'start_at' => mock_time('+10 days', '09:00'), 'end_at' => mock_time('+20 days', '18:00'), 'voter_count' => 0,
            'published_at' => null, 'created_by' => 1, 'updated_by' => 1,
            'created_at' => mock_time('-2 hours'), 'updated_at' => mock_time('-2 hours'), 'deleted_at' => null,
        ],
    ];
}

function mock_base_options(): array
{
    static $options = null;
    if ($options !== null) {
        return $options;
    }
    // poll_id => [[id, label, description, vote_count], ...]
    $raw = [
        1 => [[1, '牛肉麵', '巷口老王，紅燒、清燉任選', 38], [2, '排骨便當', '附三樣配菜與滷蛋', 46], [3, '義大利麵', null, 13], [4, '日式拉麵', null, 22], [5, '健康餐盒', '低卡、高蛋白', 9]],
        2 => [[11, '花蓮太魯閣', '峽谷步道、七星潭', 28], [12, '台南古都巡禮', '老街、廟宇與小吃', 19], [13, '墾丁海邊', '浮潛、沙灘', 22], [14, '宜蘭溫泉', '礁溪泡湯、羅東夜市', 31], [15, '澎湖跳島', '需搭船，交通費較高', 12], [16, '阿里山日出', '森林鐵路、雲海', 18]],
        3 => [[31, '春天', null, 89], [32, '夏天', null, 43], [33, '秋天', null, 112], [34, '冬天', null, 58]],
        4 => [[41, '樂團演唱', null, 30], [42, '舞蹈表演', null, 22], [43, '搞笑短劇', null, 25], [44, '魔術秀', null, 10]],
        5 => [[51, '方案 A：極簡線條', null, 0], [52, '方案 B：手繪插畫', null, 0], [53, '方案 C：幾何圖形', null, 0], [54, '方案 D：文字標誌', null, 0]],
        6 => [[61, 'AI 與教育', null, 27], [62, '永續發展', null, 20], [63, '數位落差', null, 17]],
        7 => [[71, '10/18（六）', null, 30], [72, '10/19（日）', null, 26], [73, '10/25（六）', null, 20]],
        8 => [[81, '週一晚上', null, 0], [82, '週三晚上', null, 0], [83, '週六下午', null, 0]],
    ];
    $options = [];
    foreach ($raw as $pollId => $rows) {
        foreach ($rows as $i => [$id, $label, $desc, $count]) {
            $options[$pollId][] = [
                'id' => $id, 'poll_id' => $pollId, 'label' => $label, 'description' => $desc,
                'image' => null, 'sort_order' => $i, 'vote_count' => $count,
            ];
        }
    }
    return $options;
}

/** 示範會員小明的投票紀錄（已計入上方選項的 vote_count） */
function mock_base_votes(): array
{
    static $votes = null;
    return $votes ??= [
        ['id' => 9001, 'poll_id' => 3, 'user_id' => 15, 'voter_token' => null, 'ip_address' => '203.0.113.5', 'user_agent' => null, 'created_at' => mock_time('-2 hours'), 'option_ids' => [31]],
        ['id' => 9002, 'poll_id' => 6, 'user_id' => 15, 'voter_token' => null, 'ip_address' => '203.0.113.5', 'user_agent' => null, 'created_at' => mock_time('-9 days', '10:02'), 'option_ids' => [61]],
        ['id' => 9003, 'poll_id' => 7, 'user_id' => 15, 'voter_token' => null, 'ip_address' => '203.0.113.5', 'user_agent' => null, 'created_at' => mock_time('-60 days', '13:40'), 'option_ids' => [71]],
    ];
}

/** 每日投票數（自開始日起算，對應正式版的 GROUP BY DATE(created_at)） */
function mock_base_daily(): array
{
    return [
        1 => [32, 41, 34, 21],
        2 => [5, 8, 6, 4, 7, 9, 6],
        3 => [80, 95, 70, 57],
        4 => [25, 30, 20, 12],
        6 => [10, 12, 9, 8, 7, 6, 5, 4, 3],
        7 => [30, 20, 15, 11],
    ];
}

/** 會員／訪客投票人數（對應正式版依 user_id 是否為 NULL 分組統計） */
function mock_base_voter_split(): array
{
    return [
        1 => ['member' => 34, 'guest' => 94],
        2 => ['member' => 45, 'guest' => 0],
        3 => ['member' => 51, 'guest' => 251],
        4 => ['member' => 87, 'guest' => 0],
        6 => ['member' => 64, 'guest' => 0],
        7 => ['member' => 20, 'guest' => 56],
    ];
}

function mock_base_logs(): array
{
    return [
        ['id' => 5, 'admin_id' => 1, 'action' => 'poll.publish', 'target_type' => 'poll', 'target_id' => 4, 'detail' => null, 'ip_address' => '203.0.113.10', 'created_at' => mock_time('-5 hours')],
        ['id' => 4, 'admin_id' => 1, 'action' => 'poll.update', 'target_type' => 'poll', 'target_id' => 1,
            'detail' => ['before' => ['end_at' => mock_time('+4 days', '18:00'), '選項 #1' => '牛肉面'], 'after' => ['end_at' => mock_time('+6 days', '18:00'), '選項 #1' => '牛肉麵']],
            'ip_address' => '203.0.113.10', 'created_at' => mock_time('-1 day', '17:05')],
        ['id' => 3, 'admin_id' => 1, 'action' => 'poll.create', 'target_type' => 'poll', 'target_id' => 5, 'detail' => null, 'ip_address' => '203.0.113.10', 'created_at' => mock_time('-1 day', '11:20')],
        ['id' => 2, 'admin_id' => 1, 'action' => 'user.disable', 'target_type' => 'user', 'target_id' => 351,
            'detail' => ['before' => ['status' => 'active'], 'after' => ['status' => 'disabled']], 'ip_address' => '203.0.113.10', 'created_at' => mock_time('-2 days', '15:48')],
        ['id' => 1, 'admin_id' => 2, 'action' => 'poll.unpublish', 'target_type' => 'poll', 'target_id' => 7, 'detail' => null, 'ip_address' => '198.51.100.24', 'created_at' => mock_time('-3 days', '10:00')],
    ];
}

/* =====================================================================
   users
   ===================================================================== */

function users_all(): array
{
    $store = &mock_store();
    $users = mock_base_users() + $store['users_new'];
    foreach ($store['users_patch'] as $id => $patch) {
        if (isset($users[$id])) {
            $users[$id] = array_merge($users[$id], $patch);
        }
    }
    return $users;
}

function user_find(int $id): ?array
{
    return users_all()[$id] ?? null;
}

/** 以帳號或 Email 查詢（不分大小寫，與資料庫 utf8mb4_unicode_ci 行為一致） */
function user_find_by_login(string $account): ?array
{
    $account = strtolower($account);
    foreach (users_all() as $user) {
        if (strtolower($user['username']) === $account || strtolower($user['email']) === $account) {
            return $user;
        }
    }
    return null;
}

function user_username_exists(string $username, ?int $exceptId = null): bool
{
    foreach (users_all() as $user) {
        if ($user['id'] !== $exceptId && strtolower($user['username']) === strtolower($username)) {
            return true;
        }
    }
    return false;
}

function user_email_exists(string $email, ?int $exceptId = null): bool
{
    foreach (users_all() as $user) {
        if ($user['id'] !== $exceptId && strtolower($user['email']) === strtolower($email)) {
            return true;
        }
    }
    return false;
}

function user_create(array $data): array
{
    $store = &mock_store();
    $id = max(array_keys(users_all())) + 1;
    $now = date('Y-m-d H:i:s');
    $user = [
        'id' => $id, 'username' => $data['username'], 'email' => $data['email'],
        'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
        'display_name' => $data['display_name'], 'role' => 'member', 'status' => 'active',
        'last_login_at' => null, 'created_at' => $now, 'updated_at' => $now,
    ];
    $store['users_new'][$id] = $user;
    return $user;
}

function user_update(int $id, array $fields): void
{
    $store = &mock_store();
    $fields['updated_at'] = date('Y-m-d H:i:s');
    if (isset($store['users_new'][$id])) {
        $store['users_new'][$id] = array_merge($store['users_new'][$id], $fields);
    } else {
        $store['users_patch'][$id] = array_merge($store['users_patch'][$id] ?? [], $fields);
    }
}

function user_set_password(int $id, string $password): void
{
    user_update($id, ['password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
}

function user_verify_password(array $user, string $password): bool
{
    // 註冊或改過密碼的帳號已有雜湊，直接比對
    if ($user['password_hash'] !== null) {
        return password_verify($password, $user['password_hash']);
    }
    // ⚠️ 僅供本機練習，不可上線：示範帳號沒有雜湊，改用 MOCK_DEMO_PASSWORDS 的明文密碼產生雜湊再比對
    static $demoHashes = [];
    $plain = MOCK_DEMO_PASSWORDS[$user['username']] ?? MOCK_DEMO_PASSWORD;
    $demoHashes[$plain] ??= password_hash($plain, PASSWORD_DEFAULT);
    return password_verify($password, $demoHashes[$plain]);
}

function user_vote_count(int $userId): int
{
    return count(array_filter(votes_all(), static fn ($v) => $v['user_id'] === $userId));
}

/* =====================================================================
   login_attempts
   ===================================================================== */

function login_attempt_record(string $identifier, bool $success): void
{
    $store = &mock_store();
    $store['login_attempts'][] = [
        'identifier' => strtolower($identifier), 'ip_address' => client_ip(),
        'is_success' => $success ? 1 : 0, 'created_at' => time(),
    ];
}

/** 同一帳號或 IP 在鎖定期間內的失敗次數 */
function login_recent_failures(string $identifier): int
{
    $store = &mock_store();
    $since = time() - LOGIN_LOCK_SECONDS;
    $identifier = strtolower($identifier);
    $byId = $byIp = 0;
    foreach ($store['login_attempts'] as $a) {
        if ($a['is_success'] || $a['created_at'] < $since) {
            continue;
        }
        $byId += $a['identifier'] === $identifier ? 1 : 0;
        $byIp += $a['ip_address'] === client_ip() ? 1 : 0;
    }
    return max($byId, $byIp);
}

/* =====================================================================
   polls / poll_options
   ===================================================================== */

/** 全部投票（含已軟刪除；呼叫端自行過濾），voter_count 已含本次 Session 的投票 */
function polls_all(): array
{
    $store = &mock_store();
    $polls = mock_base_polls() + $store['polls_new'];
    foreach ($store['polls_patch'] as $id => $patch) {
        if (isset($polls[$id])) {
            $polls[$id] = array_merge($polls[$id], $patch);
        }
    }
    foreach ($store['votes'] as $vote) {
        if (isset($polls[$vote['poll_id']])) {
            $polls[$vote['poll_id']]['voter_count']++;
        }
    }
    return $polls;
}

/** 依 id 取得未刪除的投票（不論上下架狀態） */
function poll_find(int $id): ?array
{
    $poll = polls_all()[$id] ?? null;
    return ($poll && $poll['deleted_at'] === null) ? $poll : null;
}

/** 投票的選項，vote_count 已含本次 Session 的投票 */
function poll_options(int $pollId): array
{
    $store = &mock_store();
    $rows = $store['options'][$pollId] ?? mock_base_options()[$pollId] ?? [];
    $extra = [];
    foreach ($store['votes'] as $vote) {
        foreach ($vote['option_ids'] as $optionId) {
            $extra[$optionId] = ($extra[$optionId] ?? 0) + 1;
        }
    }
    foreach ($rows as &$row) {
        $row['vote_count'] += $extra[$row['id']] ?? 0;
    }
    unset($row);
    usort($rows, static fn ($a, $b) => $a['sort_order'] <=> $b['sort_order']);
    return $rows;
}

function mock_next_option_id(): int
{
    $store = &mock_store();
    $max = 0;
    foreach (mock_base_options() as $rows) {
        foreach ($rows as $row) {
            $max = max($max, $row['id']);
        }
    }
    foreach ($store['options'] as $rows) {
        foreach ($rows as $row) {
            $max = max($max, $row['id']);
        }
    }
    return $max + 1;
}

/**
 * 新增或更新投票與選項。
 * $options：[['id' => int|null, 'label' => ..., 'description' => ...], ...]，依陣列順序排序。
 * 回傳投票 id。
 */
function poll_save(?array $poll, array $fields, array $options, int $adminId): int
{
    $store = &mock_store();
    $now = date('Y-m-d H:i:s');

    if ($poll === null) {
        $id = max(array_keys(polls_all())) + 1;
        $store['polls_new'][$id] = array_merge([
            'id' => $id, 'cover_image' => null, 'voter_count' => 0, 'published_at' => null,
            'created_by' => $adminId, 'created_at' => $now, 'deleted_at' => null,
        ], $fields, ['updated_by' => $adminId, 'updated_at' => $now]);
        $existing = [];
    } else {
        $id = $poll['id'];
        poll_update_fields($id, $fields + ['updated_by' => $adminId]);
        $existing = [];
        foreach ($store['options'][$id] ?? mock_base_options()[$id] ?? [] as $row) {
            $existing[$row['id']] = $row;
        }
    }

    $rows = [];
    $nextId = mock_next_option_id();
    foreach (array_values($options) as $i => $opt) {
        $old = ($opt['id'] !== null && isset($existing[$opt['id']])) ? $existing[$opt['id']] : null;
        $rows[] = [
            'id' => $old['id'] ?? $nextId++,
            'poll_id' => $id,
            'label' => $opt['label'],
            'description' => $opt['description'] !== '' ? $opt['description'] : null,
            'image' => $old['image'] ?? null,
            'sort_order' => $i,
            'vote_count' => $old['vote_count'] ?? 0,
        ];
    }
    $store['options'][$id] = $rows;
    return $id;
}

function poll_update_fields(int $id, array $fields): void
{
    $store = &mock_store();
    $fields['updated_at'] = date('Y-m-d H:i:s');
    if (isset($store['polls_new'][$id])) {
        $store['polls_new'][$id] = array_merge($store['polls_new'][$id], $fields);
    } else {
        $store['polls_patch'][$id] = array_merge($store['polls_patch'][$id] ?? [], $fields);
    }
}

/* =====================================================================
   votes / vote_items
   ===================================================================== */

/** 全部投票紀錄；每筆含 option_ids（正式版由 vote_items 組成） */
function votes_all(): array
{
    $store = &mock_store();
    return array_merge(mock_base_votes(), $store['votes']);
}

/**
 * 找出此投票者在某投票的紀錄：會員以 user_id，免登入投票另以 Cookie 憑證比對（docs/01 4.3）。
 */
function vote_find_for(int $pollId, ?int $userId, ?string $token): ?array
{
    foreach (votes_all() as $vote) {
        if ($vote['poll_id'] !== $pollId) {
            continue;
        }
        if (($userId !== null && $vote['user_id'] === $userId) || ($token !== null && $vote['voter_token'] === $token)) {
            return $vote;
        }
    }
    return null;
}

function vote_count_by_ip(int $pollId, string $ip): int
{
    return count(array_filter(votes_all(), static fn ($v) => $v['poll_id'] === $pollId && $v['ip_address'] === $ip));
}

/** 寫入投票（正式版在交易內寫入 votes、vote_items 並累加票數，見 docs/03 4.3） */
function vote_create(int $pollId, ?int $userId, ?string $token, array $optionIds): array
{
    $store = &mock_store();
    $maxId = 0;
    foreach (votes_all() as $v) {
        $maxId = max($maxId, $v['id']);
    }
    $vote = [
        'id' => $maxId + 1, 'poll_id' => $pollId, 'user_id' => $userId, 'voter_token' => $token,
        'ip_address' => client_ip(), 'user_agent' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
        'created_at' => date('Y-m-d H:i:s'), 'option_ids' => array_values($optionIds),
    ];
    $store['votes'][] = $vote;
    return $vote;
}

/** 每日投票數：['Y-m-d' => 票數] */
function poll_daily_counts(array $poll): array
{
    $counts = [];
    $start = strtotime(date('Y-m-d', strtotime($poll['start_at'])));
    foreach (mock_base_daily()[$poll['id']] ?? [] as $i => $n) {
        $counts[date('Y-m-d', strtotime("+{$i} days", $start))] = $n;
    }
    $store = &mock_store();
    foreach ($store['votes'] as $vote) {
        if ($vote['poll_id'] === $poll['id']) {
            $day = substr($vote['created_at'], 0, 10);
            $counts[$day] = ($counts[$day] ?? 0) + 1;
        }
    }
    ksort($counts);
    return $counts;
}

/** 會員／訪客投票人數 */
function poll_voter_split(int $pollId): array
{
    $split = mock_base_voter_split()[$pollId] ?? ['member' => 0, 'guest' => 0];
    $store = &mock_store();
    foreach ($store['votes'] as $vote) {
        if ($vote['poll_id'] === $pollId) {
            $split[$vote['user_id'] === null ? 'guest' : 'member']++;
        }
    }
    return $split;
}

function today_vote_count(): int
{
    $today = date('Y-m-d');
    $total = 0;
    foreach (polls_all() as $poll) {
        $total += poll_daily_counts($poll)[$today] ?? 0;
    }
    return $total;
}

/* =====================================================================
   admin_logs
   ===================================================================== */

function admin_logs_all(): array
{
    $store = &mock_store();
    $logs = array_merge(mock_base_logs(), $store['logs']);
    usort($logs, static fn ($a, $b) => [$b['created_at'], $b['id']] <=> [$a['created_at'], $a['id']]);
    return $logs;
}

function admin_log(int $adminId, string $action, string $targetType, int $targetId, ?array $detail = null): void
{
    $store = &mock_store();
    $maxId = 0;
    foreach (admin_logs_all() as $log) {
        $maxId = max($maxId, $log['id']);
    }
    $store['logs'][] = [
        'id' => $maxId + 1, 'admin_id' => $adminId, 'action' => $action, 'target_type' => $targetType,
        'target_id' => $targetId, 'detail' => $detail, 'ip_address' => client_ip(), 'created_at' => date('Y-m-d H:i:s'),
    ];
}
