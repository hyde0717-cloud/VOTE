<?php
/**
 * 伺服器端表單驗證。每個函式回傳錯誤陣列：['欄位名稱' => '錯誤訊息']，空陣列代表通過。
 * '_form' 代表不屬於單一欄位的錯誤，顯示在表單上方。
 *
 * 規則來源：
 *   - docs/01-功能規格.md：M-01 註冊、M-03 登入保護、M-05 個人資料、A-03／4.5 投票設定、4.2 投票判斷
 *   - docs/03-資料庫設計.md 第 3 節：各欄位長度與允許值
 */
declare(strict_types=1);

/* =====================================================================
   會員
   ===================================================================== */

/** 密碼規則：至少 8 碼且同時含英文與數字（M-01） */
function password_rule_error(string $password): ?string
{
    if ($password === '') {
        return '請輸入密碼';
    }
    if (strlen($password) < 8) {
        return '密碼至少需要 8 個字元';
    }
    if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        return '密碼需同時包含英文與數字';
    }
    return null;
}

function email_error(string $email, ?int $exceptUserId = null): ?string
{
    if ($email === '') {
        return '請輸入 Email';
    }
    if (strlen($email) > 191) {
        return 'Email 不可超過 191 個字元';
    }
    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        return 'Email 格式不正確';
    }
    if (user_email_exists($email, $exceptUserId)) {
        return '此 Email 已被註冊';
    }
    return null;
}

function display_name_error(string $name): ?string
{
    if ($name === '') {
        return '請輸入暱稱';
    }
    if (text_length($name) > 50) {
        return '暱稱不可超過 50 個字';
    }
    return null;
}

/** 註冊（M-01） */
function validate_register(array $in): array
{
    $errors = [];

    if ($in['username'] === '') {
        $errors['username'] = '請輸入帳號';
    } elseif (!preg_match('/^[A-Za-z0-9_]{4,20}$/', $in['username'])) {
        $errors['username'] = '帳號需為 4–20 個字，限英文、數字與底線';
    } elseif (user_username_exists($in['username'])) {
        $errors['username'] = '此帳號已被使用';
    }

    if ($e = email_error($in['email'])) {
        $errors['email'] = $e;
    }
    if ($e = display_name_error($in['display_name'])) {
        $errors['display_name'] = $e;
    }
    if ($e = password_rule_error($in['password'])) {
        $errors['password'] = $e;
    }

    if ($in['password_confirm'] === '') {
        $errors['password_confirm'] = '請再輸入一次密碼';
    } elseif ($in['password_confirm'] !== $in['password']) {
        $errors['password_confirm'] = '兩次輸入的密碼不一致';
    }

    return $errors;
}

/** 登入欄位必填檢查（帳密比對與鎖定在 login.php） */
function validate_login(array $in): array
{
    $errors = [];
    if ($in['account'] === '') {
        $errors['account'] = '請輸入帳號或 Email';
    }
    if ($in['password'] === '') {
        $errors['password'] = '請輸入密碼';
    }
    return $errors;
}

/** 個人資料（M-05） */
function validate_profile(array $in, int $userId): array
{
    $errors = [];
    if ($e = display_name_error($in['display_name'])) {
        $errors['display_name'] = $e;
    }
    if ($e = email_error($in['email'], $userId)) {
        $errors['email'] = $e;
    }
    return $errors;
}

/** 修改密碼：需輸入舊密碼（M-05） */
function validate_password_change(array $in, array $user): array
{
    $errors = [];
    if ($in['current_password'] === '') {
        $errors['current_password'] = '請輸入目前的密碼';
    } elseif (!user_verify_password($user, $in['current_password'])) {
        $errors['current_password'] = '目前的密碼不正確';
    }
    if ($e = password_rule_error($in['new_password'])) {
        $errors['new_password'] = $e;
    }
    if ($in['new_password_confirm'] === '') {
        $errors['new_password_confirm'] = '請再輸入一次新密碼';
    } elseif ($in['new_password_confirm'] !== $in['new_password']) {
        $errors['new_password_confirm'] = '兩次輸入的密碼不一致';
    }
    return $errors;
}

/* =====================================================================
   投票（docs/01 4.2 第 2–6 步；第 1 步 CSRF 與第 4 步登入檢查在 vote.php）
   ===================================================================== */

/**
 * @param array $rawIds 表單送出的 options[]
 * @return array 錯誤；通過時回傳 ['_ok' => 整理後的選項 id 陣列]
 */
function validate_vote(array $poll, mixed $rawIds, ?array $user): array
{
    $state = poll_time_state($poll);
    if ($state === 'upcoming') {
        return ['_form' => '此投票尚未開始，請於 ' . fmt_dt($poll['start_at']) . ' 後再來投票'];
    }
    if ($state === 'ended') {
        return ['_form' => '此投票已截止'];
    }

    $single = $poll['choice_type'] === 'single';
    $rawIds = is_array($rawIds) ? array_values($rawIds) : [];
    if ($rawIds === []) {
        return ['options' => $single ? '請選擇一個選項' : '請至少選擇一個選項'];
    }

    $validIds = array_column(poll_options($poll['id']), 'id');
    $ids = [];
    foreach ($rawIds as $raw) {
        $id = is_string($raw) ? filter_var($raw, FILTER_VALIDATE_INT) : false;
        if ($id === false || !in_array($id, $validIds, true) || in_array($id, $ids, true)) {
            return ['options' => '選項不正確，請重新選擇'];
        }
        $ids[] = $id;
    }

    if ($single && count($ids) !== 1) {
        return ['options' => '單選投票只能選擇一個選項'];
    }
    if (!$single && count($ids) > $poll['max_choices']) {
        return ['options' => "最多只能選 {$poll['max_choices']} 項"];
    }

    // 重複投票（4.3）
    $token = $poll['vote_mode'] === 'guest' ? voter_token() : null;
    if (vote_find_for($poll['id'], $user['id'] ?? null, $token) !== null) {
        return ['_form' => '您已經投過這個投票了'];
    }

    // 訪客同 IP 票數上限（4.3；0 = 不限制）
    if ($user === null && $poll['guest_ip_limit'] > 0
        && vote_count_by_ip($poll['id'], client_ip()) >= $poll['guest_ip_limit']) {
        return ['_form' => '此網路的投票次數已達上限'];
    }

    return ['_ok' => $ids];
}

/* =====================================================================
   後台：投票表單（docs/01 A-03、A-05、4.5；docs/03 3.2、3.3）
   ===================================================================== */

/** 上傳圖片：只接受 jpg/png/webp、2MB 以內（docs/01 第 7 節） */
function image_upload_error(?array $file): ?string
{
    if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $file['size'] > UPLOAD_MAX_BYTES) {
        return '圖片不可超過 2MB';
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return '圖片上傳失敗，請重新選擇';
    }
    if (!in_array(detect_mime($file['tmp_name']), UPLOAD_ALLOWED_MIME, true)) {
        return '只接受 JPG、PNG 或 WebP 圖片';
    }
    return null;
}

/** 依檔案內容判斷 MIME；Windows 版 PHP 預設未啟用 fileinfo 時改用 getimagesize() */
function detect_mime(string $path): string
{
    if (class_exists('finfo')) {
        return (string) (new finfo(FILEINFO_MIME_TYPE))->file($path);
    }
    $info = @getimagesize($path);
    return is_array($info) ? (string) $info['mime'] : '';
}

/** 取出多檔上傳欄位（name[]）中第 $i 個檔案 */
function uploaded_file_at(string $field, int $i): ?array
{
    $files = $_FILES[$field] ?? null;
    if (!is_array($files) || !is_array($files['error'] ?? null) || !isset($files['error'][$i])) {
        return null;
    }
    return [
        'name' => $files['name'][$i], 'type' => $files['type'][$i], 'tmp_name' => $files['tmp_name'][$i],
        'error' => $files['error'][$i], 'size' => $files['size'][$i],
    ];
}

function uploaded_file(string $field): ?array
{
    $file = $_FILES[$field] ?? null;
    return (is_array($file) && !is_array($file['error'] ?? null)) ? $file : null;
}

/**
 * 從 POST 讀取投票表單。選項以 option_id[]、option_label[]、option_desc[] 依順序對應。
 */
function read_poll_form(): array
{
    $ids = input_list('option_id');
    $labels = input_list('option_label');
    $descs = input_list('option_desc');
    $options = [];
    $count = max(count($ids), count($labels), count($descs));
    for ($i = 0; $i < $count; $i++) {
        $options[] = ['id' => $ids[$i] ?? '', 'label' => $labels[$i] ?? '', 'description' => $descs[$i] ?? ''];
    }
    return [
        'title' => input('title'),
        'description' => input('description'),
        'vote_mode' => input('vote_mode'),
        'choice_type' => input('choice_type'),
        'max_choices' => input('max_choices'),
        'result_visibility' => input('result_visibility'),
        'guest_ip_limit' => input('guest_ip_limit'),
        'start_at' => input('start_at'),
        'end_at' => input('end_at'),
        'options' => $options,
        // 已鎖定的欄位若被送出，用來檢查是否遭竄改
        '_posted' => array_intersect_key($_POST, array_flip(['vote_mode', 'choice_type', 'max_choices', 'start_at'])),
    ];
}

/**
 * 驗證投票表單。
 *
 * @param array      $form   read_poll_form() 的結果
 * @param array|null $poll   編輯時為原本的投票，新增時為 null
 * @param bool       $locked 已有人投票（4.5）
 * @param bool       $publish 是否「儲存並上架」（A-05 上架前檢查）
 * @return array 錯誤；通過時回傳 ['_ok' => ['fields' => 要寫入的欄位, 'options' => 選項]]
 */
function validate_poll_form(array $form, ?array $poll, bool $locked, bool $publish): array
{
    $errors = [];
    $now = new DateTimeImmutable();

    // 標題、說明、封面
    if ($form['title'] === '') {
        $errors['title'] = '請輸入投票標題';
    } elseif (text_length($form['title']) > 150) {
        $errors['title'] = '標題不可超過 150 個字';
    }
    if (strlen($form['description']) > 65535) {
        $errors['description'] = '說明內容過長';
    }
    if ($e = image_upload_error(uploaded_file('cover_image'))) {
        $errors['cover_image'] = $e;
    }

    // 選項：完全空白（無 id、文字、說明）的列忽略；錯誤以原本的列序號標示
    $existingIds = $poll ? array_column(poll_options($poll['id']), 'id') : [];
    $options = [];
    foreach ($form['options'] as $i => $opt) {
        $file = uploaded_file_at('option_image', $i);
        $hasFile = $file !== null && $file['error'] !== UPLOAD_ERR_NO_FILE;
        if ($opt['id'] === '' && $opt['label'] === '' && $opt['description'] === '' && !$hasFile) {
            continue;
        }
        $id = null;
        if ($opt['id'] !== '') {
            $id = filter_var($opt['id'], FILTER_VALIDATE_INT);
            if ($id === false || !in_array($id, $existingIds, true)) {
                $errors['options'] = '選項資料不正確，請重新整理頁面';
                continue;
            }
        }
        if ($opt['label'] === '') {
            $errors["option_label.$i"] = '請填寫選項文字';
        } elseif (text_length($opt['label']) > 100) {
            $errors["option_label.$i"] = '選項文字不可超過 100 個字';
        }
        if (text_length($opt['description']) > 255) {
            $errors["option_desc.$i"] = '補充說明不可超過 255 個字';
        }
        if ($e = image_upload_error($file)) {
            $errors["option_image.$i"] = $e;
        }
        $options[] = ['id' => $id, 'label' => $opt['label'], 'description' => $opt['description']];
    }

    if ($locked) {
        // 4.5：已有投票紀錄，不可新增或刪除選項
        $postedIds = array_column($options, 'id');
        sort($postedIds);
        $sortedExisting = $existingIds;
        sort($sortedExisting);
        if ($postedIds !== $sortedExisting) {
            $errors['options'] ??= '已有投票紀錄，不可新增或刪除選項';
        }
    } elseif (count($options) < POLL_MIN_OPTIONS) {
        $errors['options'] ??= '至少需要 ' . POLL_MIN_OPTIONS . ' 個選項';
    } elseif (count($options) > POLL_MAX_OPTIONS) {
        $errors['options'] ??= '最多只能有 ' . POLL_MAX_OPTIONS . ' 個選項';
    }

    // 投票類型、選擇方式、開始時間：已有投票時沿用原值，若被竄改送出則拒絕（4.5）
    if ($locked) {
        $lockedValues = [
            'vote_mode' => $poll['vote_mode'],
            'choice_type' => $poll['choice_type'],
            'max_choices' => (string) $poll['max_choices'],
            'start_at' => to_datetime_local($poll['start_at']),
        ];
        foreach ($form['_posted'] as $key => $value) {
            if (!is_string($value) || trim($value) !== $lockedValues[$key]) {
                $errors[$key] = '已有投票紀錄，此欄位不可修改';
            }
        }
        $voteMode = $poll['vote_mode'];
        $choiceType = $poll['choice_type'];
        $maxChoices = $poll['max_choices'];
        $start = new DateTimeImmutable($poll['start_at']);
    } else {
        $voteMode = $form['vote_mode'];
        if (!isset(POLL_MODE_LABELS[$voteMode])) {
            $errors['vote_mode'] = '請選擇投票類型';
        }
        $choiceType = $form['choice_type'];
        $maxChoices = 1;
        if (!isset(POLL_CHOICE_LABELS[$choiceType])) {
            $errors['choice_type'] = '請選擇單選或複選';
        } elseif ($choiceType === 'multiple') {
            $max = filter_var($form['max_choices'], FILTER_VALIDATE_INT);
            if ($max === false || $max < 1) {
                $errors['max_choices'] = '最多可選數需為 1 以上的整數';
            } elseif (count($options) >= POLL_MIN_OPTIONS && $max > count($options)) {
                $errors['max_choices'] = '最多可選數不可大於選項數（' . count($options) . '）';
            } else {
                $maxChoices = $max;
            }
        }
        $start = null;
        if ($form['start_at'] === '') {
            $errors['start_at'] = '請選擇開始時間';
        } elseif (!$start = parse_datetime_local($form['start_at'])) {
            $errors['start_at'] = '開始時間格式不正確';
        }
    }

    // 結果公開方式、訪客同 IP 上限
    if (!isset(POLL_VISIBILITY_LABELS[$form['result_visibility']])) {
        $errors['result_visibility'] = '請選擇結果公開方式';
    }
    $ipLimit = filter_var($form['guest_ip_limit'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 65535]]);
    if ($ipLimit === false) {
        $errors['guest_ip_limit'] = '請輸入 0 – 65535 的整數';
    }

    // 結束時間
    $end = null;
    if ($form['end_at'] === '') {
        $errors['end_at'] = '請選擇結束時間';
    } elseif (!$end = parse_datetime_local($form['end_at'])) {
        $errors['end_at'] = '結束時間格式不正確';
    } elseif ($start && $end <= $start) {
        $errors['end_at'] = '結束時間必須晚於開始時間';
    } elseif ($locked && $end <= $now) {
        $errors['end_at'] = '已有投票紀錄，結束時間不可早於現在';
    } elseif ($publish && $end <= $now) {
        $errors['end_at'] = '結束時間已過，請修改後再上架';
    }

    if ($errors) {
        return $errors;
    }

    return ['_ok' => [
        'fields' => [
            'title' => $form['title'],
            'description' => $form['description'] !== '' ? $form['description'] : null,
            'vote_mode' => $voteMode,
            'choice_type' => $choiceType,
            'max_choices' => $maxChoices,
            'result_visibility' => $form['result_visibility'],
            'guest_ip_limit' => $ipLimit,
            'start_at' => $start->format('Y-m-d H:i:s'),
            'end_at' => $end->format('Y-m-d H:i:s'),
        ],
        'options' => $options,
    ]];
}
