<?php
/**
 * Builder wizard help: step tips + Piper voice, autosave, finish-later email,
 * and a short after-publish checklist for the owner.
 * Voice clips are pre-generated with the free Piper voice (same family as the
 * claim-page guide). Nothing autoplays. No paid voice service.
 */
if (!defined('ABSPATH') && php_sapi_name() !== 'cli') {
    exit;
}


function apd_sites_wizard_ctx(?int $id = null, ?string $template = null): array
{
    static $ctx = array('id' => 0, 'template' => '');
    if ($id !== null) {
        $ctx['id'] = (int) $id;
        if ($template !== null) {
            $ctx['template'] = (string) $template;
        }
    }
    return $ctx;
}

function apd_sites_wizard_tips(): array
{
    return array(
        1 => 'Browse the designs and pick the one that feels closest to your business. You can change it later. Nothing else is needed on this step.',
        2 => 'Fill in your business name, phone and the area you serve. Have a logo file ready if you have one — it is optional.',
        3 => 'List the main services you offer, in plain words. Two or three is plenty to start with.',
        4 => 'This is the writing on your site — a short About and a headline. You can write it yourself or use “Write it for me”, then change anything you like.',
        5 => 'Add your own photos if you have them. If not, you can continue with the sample photos and replace them later.',
        6 => 'This is how your site will look. Scroll through, then continue if you are happy, or go back to change something.',
        7 => 'When you send it for review, we check it before it goes live. You can still come back and edit. No payment is needed on this step.',
    );
}

function apd_sites_wizard_voice_lang(): string
{
    $lang = 'en';
    if (function_exists('apd_sites_lang')) {
        $l = apd_sites_lang();
        if (is_string($l) && $l !== '') {
            $lang = strtolower($l);
        }
    }
    if ($lang === 'en-au' || $lang === 'en-us' || $lang === 'en-gb') {
        $lang = 'en';
    }
    if ($lang === 'zh-cn' || $lang === 'zh-hans' || $lang === 'cn') {
        $lang = 'zh';
    }
    return $lang !== '' ? $lang : 'en';
}

function apd_sites_wizard_voice_url(int $step, string $lang = ''): string
{
    $step = max(1, min(7, $step));
    $lang = $lang !== '' ? $lang : apd_sites_wizard_voice_lang();
    $try  = array($lang);
    foreach ($try as $code) {
        $rel = 'wizard-voice/v1/' . $code . '/step-' . $step . '.mp3';
        $path = rtrim((string) (defined('ABSPATH') ? ABSPATH : ''), '/\\') . '/' . $rel;
        if (is_file($path) && filesize($path) > 500) {
            $url = function_exists('home_url') ? home_url('/' . $rel) : '/' . $rel;
            return $url . '?v=' . filemtime($path);
        }
    }
    return '';
}

function apd_sites_wizard_tip_html(int $step): string
{
    $tips = apd_sites_wizard_tips();
    if (!isset($tips[$step])) {
        return '';
    }
    $text = apd_sites_wizard_tip_text($step);
    $voice = apd_sites_wizard_voice_url($step);
    $html  = '<div class="apd-tip" data-apd-tip="1">';
    $html .= '<p class="apd-tip-text">' . esc_html($text) . '</p>';
    if ($voice !== '') {
        $html .= '<button type="button" class="apd-tip-speak" data-src="' . esc_url($voice) . '" aria-label="' . esc_attr(apd_sites_t('Listen to this tip')) . '">';
        $html .= '<span aria-hidden="true">▶</span> ' . esc_html(apd_sites_t('Listen')) . '</button>';
        $html .= '<small class="apd-tip-note">' . esc_html(apd_sites_t('Computer-generated voice. Nothing plays until you press Listen.')) . '</small>';
    }
    $html .= '</div>';
    return $html;
}

function apd_sites_wizard_chrome_css(): string
{
    return '<style>'
        . '.apd-tip{background:#f4faf7;border:1px solid #cfe0d8;border-radius:12px;padding:14px 16px;margin:0 0 18px;font-size:17px;line-height:1.5;color:#1f2937}'
        . '.apd-tip-text{margin:0 0 10px}'
        . '.apd-tip-speak{font:inherit;font-weight:700;font-size:16px;min-height:44px;padding:8px 16px;border-radius:10px;border:1px solid #0b6e4f;background:#0b6e4f;color:#fff;cursor:pointer}'
        . '.apd-tip-speak[aria-pressed="true"]{background:#fff;color:#0b6e4f}'
        . '.apd-tip-note{display:block;margin:8px 0 0;color:#4b5563;font-size:13px}'
        . '.apd-save-row{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin:12px 0 0}'
        . '.apd-saved{min-height:24px;font-size:15px;font-weight:600;color:#0b6e4f}'
        . '.apd-saved.is-saving{color:#6b7280;font-weight:500}'
        . '.apd-saved.is-error{color:#b91c1c}'
        . '.apd-finish-later{font:inherit;font-weight:700;min-height:44px;padding:10px 16px;border-radius:10px;border:1px solid #d1d5db;background:#fff;color:#1f2937;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center}'
        . '.apd-checklist{background:#fffbeb;border:1px solid #f6d98b;border-radius:12px;padding:14px 16px;margin:16px 0;font-size:16px;line-height:1.5}'
        . '.apd-checklist h2{margin:0 0 8px;font-size:18px}'
        . '.apd-checklist ul{margin:0;padding:0 0 0 1.2em}'
        . '.apd-checklist li.done{color:#4b5563;text-decoration:line-through}'
        . '.apd-sites-wizard{font-size:16px}'
        . '</style>';
}

function apd_sites_wizard_chrome_js(int $listing_id, int $step, string $template): string
{
    $ajax = function_exists('admin_url') ? admin_url('admin-ajax.php') : '/wp-admin/admin-ajax.php';
    $nonce = function_exists('wp_create_nonce') ? wp_create_nonce('apd-sites-autosave') : '';
    $resume = function_exists('apd_sites_owner_url') ? apd_sites_owner_url($listing_id) : '';
    $saved = esc_js(function_exists('apd_sites_t') ? apd_sites_t('Saved') : 'Saved');
    $saving = esc_js(function_exists('apd_sites_t') ? apd_sites_t('Saving…') : 'Saving…');
    $err = esc_js(function_exists('apd_sites_t') ? apd_sites_t('Could not save just now. Try again in a moment.') : 'Could not save just now. Try again in a moment.');
    $later_ok = esc_js(function_exists('apd_sites_t') ? apd_sites_t('Saved. You can come back any time with this page. If we have your email, we have also sent you a link.') : 'Saved. You can come back any time with this page.');
    $lid = (int) $listing_id;
    $st = (int) $step;
    $tpl = esc_js($template);
    $ajax_js = esc_js($ajax);
    $nonce_js = esc_js($nonce);
    return '<script>(function(){var ajax="'.$ajax_js.'",nonce="'.$nonce_js.'",lid='.$lid.',step='.$st.',tpl="'.$tpl.'";'
        . 'function tipInit(){var btns=document.querySelectorAll(".apd-tip-speak");btns.forEach(function(b){if(b._ok)return;b._ok=1;var au=new Audio();au.preload="none";'
        . 'b.addEventListener("click",function(){if(!b.getAttribute("data-src"))return;if(b.getAttribute("aria-pressed")==="true"){au.pause();b.setAttribute("aria-pressed","false");b.querySelector("span").textContent="▶";return;}'
        . 'document.querySelectorAll(".apd-tip-speak[aria-pressed=true]").forEach(function(o){o.setAttribute("aria-pressed","false");o.querySelector("span").textContent="▶";});'
        . 'au.src=b.getAttribute("data-src");b.setAttribute("aria-pressed","true");b.querySelector("span").textContent="❚❚";var p=au.play();if(p&&p.catch)p.catch(function(){b.setAttribute("aria-pressed","false");b.querySelector("span").textContent="▶";});});'
        . 'au.addEventListener("ended",function(){b.setAttribute("aria-pressed","false");b.querySelector("span").textContent="▶";});});}'
        . 'function statusEl(){var s=document.getElementById("apd-saved");if(s)return s;s=document.createElement("div");s.id="apd-saved";s.className="apd-saved";s.setAttribute("aria-live","polite");var row=document.querySelector(".apd-save-row");if(row)row.appendChild(s);else{var w=document.querySelector(".apd-sites-wizard");if(w)w.insertBefore(s,w.firstChild.nextSibling);}return s;}'
        . 'function setStatus(t,cls){var all=document.querySelectorAll(".apd-saved");if(!all.length){statusEl();all=document.querySelectorAll(".apd-saved");}all.forEach(function(s){s.textContent=t;s.className="apd-saved"+(cls?" "+cls:"");});}'
        . 'var tmr=null,busy=0;'
        . 'function payload(extra){var fd=new FormData();fd.set("action","apd_sites_autosave");fd.set("_ajax_nonce",nonce);fd.set("listing_id",String(lid));fd.set("step",String(step));fd.set("template",tpl);if(extra){if(extra.finish_later)fd.set("finish_later","1");}'
        . 'var form=document.querySelector(".apd-sites-wizard form");if(form){var ex=new FormData(form);ex.forEach(function(v,k){if(k==="apd_action"||k==="_wpnonce")return;if(!fd.has(k))fd.append(k,v);});}return fd;}'
        . 'function save(extra,cb){if(busy)return;busy=1;setStatus("'.$saving.'","is-saving");fetch(ajax,{method:"POST",body:payload(extra),credentials:"same-origin"}).then(function(r){return r.json();}).then(function(j){busy=0;if(j&&j.ok){setStatus("'.$saved.'","");if(cb)cb(j);}else{setStatus((j&&j.error)||"'.$err.'","is-error");}}).catch(function(){busy=0;setStatus("'.$err.'","is-error");});}'
        . 'function bind(){var form=document.querySelector(".apd-sites-wizard form");if(form){form.addEventListener("input",function(){clearTimeout(tmr);tmr=setTimeout(function(){save();},1600);});form.addEventListener("change",function(){clearTimeout(tmr);tmr=setTimeout(function(){save();},400);});}'
        . 'document.querySelectorAll(".apd-finish-later").forEach(function(later){later.addEventListener("click",function(e){e.preventDefault();save({finish_later:1},function(j){setStatus((j&&j.message)||"'.$later_ok.'","");});});});}'
        . 'tipInit();}'
        . 'if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",function(){bind();setTimeout(function(){save();},900);});else{bind();setTimeout(function(){save();},900);}'
        . '})();</script>';
}

function apd_sites_wizard_finish_later_button(): string
{
    return '<button type="button" class="apd-finish-later" id="apd-finish-later">' . esc_html(apd_sites_t('Save and finish later')) . '</button>'
        . '<span id="apd-saved" class="apd-saved" aria-live="polite"></span>';
}

function apd_sites_wizard_wrap(string $html, int $listing_id, int $step, string $template): string
{
    return apd_sites_wizard_chrome_css() . apd_sites_wizard_tip_html($step) . $html
        . '<div class="apd-save-row">' . apd_sites_wizard_finish_later_button() . '</div>'
        . apd_sites_wizard_chrome_js($listing_id, $step, $template);
}


function apd_sites_save_progress(int $listing_id, string $template, array $data): void
{
    $row = function_exists('apd_sites_get_site_by_listing') ? apd_sites_get_site_by_listing($listing_id) : null;
    $status = $row ? (string) $row['status'] : 'draft';
    if ($status === '' || $status === 'draft') {
        if (function_exists('apd_sites_save_draft')) {
            $step = isset($data['_wizard_step']) ? (int) $data['_wizard_step'] : 0;
            apd_sites_save_draft($listing_id, $template, $data, $step);
            return;
        }
        $status = 'draft';
    }
    $uid = $row ? (int) $row['user_id'] : (function_exists('apd_me') ? apd_me() : 0);
    if (function_exists('apd_sites_save_site')) {
        apd_sites_save_site($listing_id, $uid, $template, $data, $status);
    }
}

function apd_sites_wizard_tip_text(int $step): string
{
    $tips = apd_sites_wizard_tips();
    $en = $tips[$step] ?? '';
    $lang = apd_sites_wizard_voice_lang();
    $map = apd_sites_wizard_tip_i18n();
    if (isset($map[$lang][$step]) && $map[$lang][$step] !== '') {
        return $map[$lang][$step];
    }
    return function_exists('apd_sites_t') ? apd_sites_t($en) : $en;
}

function apd_sites_wizard_tip_i18n(): array
{
    return array(
        'es' => array(
            1 => 'Mire los diseños y elija el que más se acerque a su negocio. Puede cambiarlo después. En este paso no necesita nada más.',
            2 => 'Escriba el nombre de su negocio, el teléfono y la zona que atiende. Si tiene un archivo de logotipo, téngalo a mano; es opcional.',
            3 => 'Anote los servicios principales que ofrece, con palabras sencillas. Dos o tres bastan para empezar.',
            4 => 'Este es el texto de su sitio: un breve Acerca de usted y un titular. Puede escribirlo usted o usar “Escríbelo por mí”, y luego cambiar lo que quiera.',
            5 => 'Agregue sus propias fotos si las tiene. Si no, puede seguir con las fotos de ejemplo y cambiarlas más adelante.',
            6 => 'Así se verá su sitio. Desplácese, siga adelante si está conforme, o vuelva para cambiar algo.',
            7 => 'Cuando lo envíe a revisión, lo revisamos antes de que sea público. Todavía puede volver y editarlo. En este paso no hay que pagar.',
        ),
        'fr' => array(
            1 => 'Parcourez les modèles et choisissez celui qui correspond le mieux à votre activité. Vous pourrez le changer plus tard. Rien d’autre n’est demandé à cette étape.',
            2 => 'Indiquez le nom de votre entreprise, votre téléphone et la zone que vous desservez. Ayez un fichier de logo sous la main si vous en avez un — c’est facultatif.',
            3 => 'Listez les principaux services que vous proposez, en mots simples. Deux ou trois suffisent pour commencer.',
            4 => 'Voici le texte de votre site — un court À propos et un titre. Vous pouvez l’écrire vous-même ou utiliser « Écrivez-le pour moi », puis modifier ce que vous voulez.',
            5 => 'Ajoutez vos propres photos si vous en avez. Sinon, vous pouvez continuer avec les photos d’exemple et les remplacer plus tard.',
            6 => 'Voici à quoi ressemblera votre site. Faites défiler, continuez si vous êtes satisfait, ou revenez en arrière pour modifier quelque chose.',
            7 => 'Quand vous l’envoyez pour relecture, nous le vérifions avant qu’il soit public. Vous pourrez encore le modifier. Aucun paiement n’est demandé à cette étape.',
        ),
        'it' => array(
            1 => 'Sfoglia i modelli e scegli quello più vicino alla tua attività. Potrai cambiarlo più tardi. In questo passaggio non serve altro.',
            2 => 'Inserisci il nome della tua attività, il telefono e la zona che servi. Tieni pronto un file del logo se ce l’hai: è facoltativo.',
            3 => 'Elenca i servizi principali che offri, con parole semplici. Due o tre vanno bene per iniziare.',
            4 => 'Questo è il testo del tuo sito: un breve Chi sono e un titolo. Puoi scriverlo tu oppure usare “Scrivilo per me”, e poi modificare quello che vuoi.',
            5 => 'Aggiungi le tue foto se le hai. Altrimenti puoi continuare con le foto di esempio e sostituirle più tardi.',
            6 => 'Ecco come apparirà il tuo sito. Scorri, continua se sei soddisfatto oppure torna indietro per cambiare qualcosa.',
            7 => 'Quando lo invii in revisione, lo controlliamo prima che sia pubblico. Potrai ancora modificarlo. In questo passaggio non è richiesto alcun pagamento.',
        ),
        'zh' => array(
            1 => '浏览这些设计，选择最接近您业务的一套。以后还可以更换。这一步不需要准备其他材料。',
            2 => '填写您的商家名称、电话和服务地区。如果有标志文件，请提前准备好，这是可选的。',
            3 => '用简单的话列出您提供的主要服务。先写两三项就够了。',
            4 => '这里是网站上的文字——一段简短的简介和一个标题。您可以自己写，或使用“帮我写”，然后再随意修改。',
            5 => '如果有自己的照片，请添加上去。如果没有，可以先用示例照片，稍后再更换。',
            6 => '这就是您的网站看起来的样子。请往下看一遍，满意就继续，或者返回修改。',
            7 => '提交审核后，我们会先检查，再让网站公开。您之后仍可以编辑。这一步不需要付款。',
        ),
        'ja' => array(
            1 => 'デザインを見て、お仕事に一番近いものを選んでください。あとから変更できます。この手順では、ほかに用意するものはありません。',
            2 => '店名、電話番号、対応エリアを入力してください。ロゴのファイルがあればご用意ください。なくても構いません。',
            3 => '主なサービスを、わかりやすい言葉で書いてください。最初は2つ、3つで十分です。',
            4 => 'ここはサイトに載せる文章です。短い自己紹介と見出しです。自分で書くか、「代わりに書く」を使ってから、好きなように直せます。',
            5 => 'ご自身の写真があれば追加してください。なければサンプル写真のままで先に進め、あとから差し替えできます。',
            6 => '公開時の見え方です。スクロールして確認し、よければ次へ、直したいところがあれば戻ってください。',
            7 => '確認に出すと、公開の前にこちらでチェックします。あとから編集もできます。この手順でのお支払いは不要です。',
        ),
        'ko' => array(
            1 => '디자인을 둘러보고 사업에 가장 가까운 것을 고르세요. 나중에 바꿀 수 있습니다. 이 단계에서는 다른 준비가 필요하지 않습니다.',
            2 => '상호, 전화번호, 서비스 지역을 입력하세요. 로고 파일이 있으면 준비해 두세요. 없어도 됩니다.',
            3 => '제공하는 주요 서비스를 쉬운 말로 적어 주세요. 처음에는 두세 가지면 충분합니다.',
            4 => '이곳에 사이트에 들어갈 글을 씁니다. 짧은 소개와 제목입니다. 직접 쓰거나 “대신 작성”을 사용한 뒤 원하는 대로 고칠 수 있습니다.',
            5 => '직접 찍은 사진이 있으면 추가하세요. 없다면 예시 사진으로 진행한 뒤 나중에 바꿔도 됩니다.',
            6 => '사이트가 이렇게 보입니다. 스크롤해 보시고 괜찮으면 계속, 고치고 싶으면 이전 단계로 돌아가세요.',
            7 => '검토 요청을 보내시면 공개 전에 저희가 확인합니다. 이후에도 수정할 수 있습니다. 이 단계에서는 결제가 필요하지 않습니다.',
        ),
    );
}

function apd_sites_owner_email(object $listing, array $data = array()): string
{
    $email = '';
    if (!empty($data['email']) && is_string($data['email'])) {
        $email = $data['email'];
    } elseif (!empty($listing->email)) {
        $email = (string) $listing->email;
    } elseif (function_exists('apd_me') && function_exists('get_userdata')) {
        $u = get_userdata(apd_me());
        if ($u && !empty($u->user_email)) {
            $email = (string) $u->user_email;
        }
    }
    $email = sanitize_email($email);
    return is_email($email) ? $email : '';
}

function apd_sites_ajax_autosave(): void
{
    if (!function_exists('wp_verify_nonce') || !wp_verify_nonce((string) ($_POST['_ajax_nonce'] ?? ''), 'apd-sites-autosave')) {
        wp_send_json(array('ok' => false, 'error' => 'Please refresh the page and try again.'), 403);
    }
    if (!is_user_logged_in()) {
        wp_send_json(array('ok' => false, 'error' => 'Please sign in.'), 401);
    }
    $listing_id = (int) ($_POST['listing_id'] ?? 0);
    $step = max(1, min(7, (int) ($_POST['step'] ?? 1)));
    $template = function_exists('apd_site_slug') ? apd_site_slug((string) ($_POST['template'] ?? '')) : sanitize_title((string) ($_POST['template'] ?? ''));
    $listing = function_exists('apd_get') ? apd_get($listing_id) : null;
    if (!is_object($listing)) {
        wp_send_json(array('ok' => false, 'error' => 'That website was not found.'), 404);
    }
    $is_admin = current_user_can('manage_options');
    if (function_exists('apd_site_can_manage') && !apd_site_can_manage((int) $listing->user_id, apd_me(), $is_admin)) {
        wp_send_json(array('ok' => false, 'error' => 'You cannot edit this website.'), 403);
    }
    $row = function_exists('apd_sites_get_site_by_listing') ? apd_sites_get_site_by_listing($listing_id) : null;
    $data = ($row && !empty($row['data'])) ? json_decode((string) $row['data'], true) : array();
    if (!is_array($data)) {
        $data = array();
    }
    $skip = array('action', '_ajax_nonce', 'listing_id', 'step', 'template', 'apd_action', '_wpnonce', 'apd_hp', 'finish_later', 'apd_multilang', 'services_extra', 'own_photos', 'logo_remove');
    foreach ($_POST as $k => $v) {
        $k = sanitize_key((string) $k);
        if ($k === '' || in_array($k, $skip, true) || str_starts_with($k, '_')) {
            continue;
        }
        if (is_array($v)) {
            continue;
        }
        $data[$k] = sanitize_text_field((string) $v);
    }
    if (isset($_POST['services']) && is_array($_POST['services'])) {
        $titles = array();
        foreach ($_POST['services'] as $title) {
            $title = sanitize_text_field((string) $title);
            if ($title !== '') {
                $titles[] = $title;
            }
        }
        if (isset($_POST['services_extra'])) {
            foreach (preg_split('/\r\n|\r|\n/', (string) $_POST['services_extra']) as $line) {
                $line = sanitize_text_field(trim((string) $line));
                if ($line !== '') {
                    $titles[] = $line;
                }
            }
        }
        $old = array();
        foreach ((array) ($data['services'] ?? array()) as $service) {
            if (is_array($service) && !empty($service['title'])) {
                $old[strtolower((string) $service['title'])] = (string) ($service['image'] ?? '');
            }
        }
        $services = array();
        $seen = array();
        foreach ($titles as $title) {
            $key = strtolower($title);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $services[] = array('title' => $title, 'text' => '', 'image' => $old[$key] ?? '');
        }
        $data['services'] = $services;
    }
    $data['_wizard_step'] = $step;
    if ($template === '' && $row) {
        $template = (string) $row['template'];
    }
    if ($template !== '' && function_exists('apd_sites_save_progress')) {
        apd_sites_save_progress($listing_id, $template, $data);
    } elseif ($template !== '' && function_exists('apd_sites_save_draft')) {
        apd_sites_save_draft($listing_id, $template, $data, $step);
    }
    $out = array('ok' => true, 'saved_at' => function_exists('apd_sites_now') ? apd_sites_now() : time());
    if (!empty($_POST['finish_later'])) {
        $out['message'] = apd_sites_send_resume_email($listing, $data, $step, $template);
    }
    wp_send_json($out);
}

function apd_sites_send_resume_email(object $listing, array $data, int $step, string $template): string
{
    $email = apd_sites_owner_email($listing, $data);
    $url = function_exists('apd_sites_step_url') ? apd_sites_step_url((int) $listing->id, $step, $template) : home_url('/my-site/' . (int) $listing->id . '/');
    $name = (string) ($data['business_name'] ?? $data['name'] ?? 'your website');
    if ($email === '') {
        return apd_sites_t('Saved. Bookmark this page so you can finish later: {url}', array('url' => $url));
    }
    $brand = function_exists('wp_specialchars_decode') ? wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES) : 'our website builder';
    $subject = sprintf('Finish your website on %s', $brand);
    $body = "Hello,\n\nYou saved a draft for {$name}. You can finish it here:\n\n{$url}\n\nOnly you can open that link when you are signed in.\n\nThanks,\n{$brand}\n";
    $sent = wp_mail($email, $subject, $body);
    if ($sent) {
        return apd_sites_t('Saved. We have emailed you a link at {email} so you can finish later.', array('email' => $email));
    }
    return apd_sites_t('Saved. We could not send the email, so please bookmark this page: {url}', array('url' => $url));
}

if (function_exists('add_action')) {
    add_action('wp_ajax_apd_sites_autosave', 'apd_sites_ajax_autosave');
}

function apd_sites_checklist_items(array $data): array
{
    $photos = array();
    if (!empty($data['photos']) && is_array($data['photos'])) {
        $photos = array_filter($data['photos']);
    }
    $about = trim((string) ($data['about'] ?? $data['description'] ?? ''));
    $sample_bits = array('sample page', 'your own business name', 'lorem ipsum');
    $about_ok = strlen($about) >= 40;
    foreach ($sample_bits as $bit) {
        if (stripos($about, $bit) !== false) {
            $about_ok = false;
        }
    }
    $logo = trim((string) ($data['logo'] ?? ''));
    return array(
        array('key' => 'photos', 'label' => 'Add your own photos', 'done' => count($photos) >= 1),
        array('key' => 'about', 'label' => 'Write a short About you in your own words', 'done' => $about_ok),
        array('key' => 'logo', 'label' => 'Add your logo, if you have one', 'done' => $logo !== ''),
        array('key' => 'phone', 'label' => 'Check your phone number is right', 'done' => trim((string) ($data['phone'] ?? '')) !== ''),
    );
}

function apd_sites_checklist_html(array $data): string
{
    $items = apd_sites_checklist_items($data);
    $open = array_filter($items, static function ($i) { return empty($i['done']); });
    if (!$open) {
        return '';
    }
    $html = '<div class="apd-checklist"><h2>' . esc_html(apd_sites_t('A few things that will make your site feel like you')) . '</h2><ul>';
    foreach ($items as $item) {
        $html .= '<li' . (!empty($item['done']) ? ' class="done"' : '') . '>' . esc_html(apd_sites_t($item['label'])) . '</li>';
    }
    $html .= '</ul></div>';
    return $html;
}

function apd_sites_maybe_checklist(int $listing_id, array $row, array $data): string
{
    $status = (string) ($row['status'] ?? '');
    if (!in_array($status, array('review', 'live', 'trial', 'pending'), true)) {
        return '';
    }
    $uid = function_exists('apd_me') ? apd_me() : 0;
    $is_admin = function_exists('current_user_can') && current_user_can('manage_options');
    $owner = isset($row['user_id']) && (int) $row['user_id'] === (int) $uid;
    if (!$owner && !$is_admin) {
        return '';
    }
    return apd_sites_checklist_html($data);
}

function apd_sites_reminder_due(array $row, array $data): bool
{
    if (!empty($data['_checklist_reminder_sent'])) {
        return false;
    }
    $status = (string) ($row['status'] ?? '');
    if (!in_array($status, array('review', 'live', 'trial'), true)) {
        return false;
    }
    $updated = strtotime((string) ($row['updated'] ?? $row['created'] ?? ''));
    if (!$updated || (time() - $updated) < 2 * DAY_IN_SECONDS) {
        return false;
    }
    $items = apd_sites_checklist_items($data);
    foreach ($items as $item) {
        if (empty($item['done'])) {
            return true;
        }
    }
    return false;
}

function apd_sites_send_checklist_reminder(array $row): bool
{
    $listing_id = (int) ($row['listing_id'] ?? 0);
    $listing = function_exists('apd_get') ? apd_get($listing_id) : null;
    if (!is_object($listing)) {
        return false;
    }
    $data = json_decode((string) ($row['data'] ?? ''), true);
    if (!is_array($data)) {
        $data = array();
    }
    if (!apd_sites_reminder_due($row, $data)) {
        return false;
    }
    $email = apd_sites_owner_email($listing, $data);
    if ($email === '') {
        return false;
    }
    $url = function_exists('apd_sites_owner_url') ? apd_sites_owner_url($listing_id) : '';
    $brand = function_exists('wp_specialchars_decode') ? wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES) : 'your website';
    $subject = 'A couple of things that will improve your website';
    $body = "Hello,\n\nYour website draft on {$brand} is underway. When you have a moment, adding your own photos and a short About you will make it feel like your business.\n\nYou can finish it here:\n{$url}\n\nWe will only send this reminder once.\n\nThanks,\n{$brand}\n";
    if (!wp_mail($email, $subject, $body)) {
        return false;
    }
    $data['_checklist_reminder_sent'] = time();
    $template = (string) ($row['template'] ?? '');
    if ($template !== '' && function_exists('apd_sites_save_progress')) {
        apd_sites_save_progress($listing_id, $template, $data);
    } elseif ($template !== '' && function_exists('apd_sites_save_site')) {
        apd_sites_save_site($listing_id, (int) ($row['user_id'] ?? 0), $template, $data, (string) $row['status']);
    }
    return true;
}
