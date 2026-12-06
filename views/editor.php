<?php
/**
 * Editor ("Meine Website"): a simple website builder, deliberately not in the search engine style.
 * Variables: $article (null for a new one; stored fields are HTML-escaped), $formError + common class variables
 */
$isNew = $article === null || !isset($article['id']);
$value = fn($key, $default = '') => decodeStored($article[$key] ?? $default);
$title = ($isNew ? 'Neuer Artikel' : 'Meine Website bearbeiten') . ' – Suchly';
$fonts = true;
$alpine = true;
$unsplash = defined('UNSPLASH_ACCESS_KEY') && UNSPLASH_ACCESS_KEY !== '' && UNSPLASH_ACCESS_KEY !== 'YOUR_ACCESS_KEY';

// Classmates that can be mentioned with "@".
$mentionables = [];
foreach ($articles as $other) {
    if (!$isNew && $other['id'] === $article['id']) {
        continue;
    }
    $mentionables[] = [
        'id' => $other['id'],
        'name' => explode(' ', trim(decodeStored($other['author'])))[0],
        'author' => decodeStored($other['author']),
        'title' => decodeStored($other['title']),
    ];
}

$state = [
    'title' => $value('title'),
    'description' => $value('description'),
    'body' => $value('body'),
    'siteName' => $value('site_name'),
    'color' => $article['color'] ?? '#1b56c4',
    'font' => $article['font'] ?? 'modern',
    'imageUrl' => $value('image_url'),
    'imageAuthor' => $value('image_author'),
    'imageAuthorUrl' => $value('image_author_url'),
    'minSentences' => (int) $session['checklist']['min_sentences'],
    'minLinks' => (int) $session['checklist']['min_links'],
    'people' => $mentionables,
];
$action = $isNew ? url($sessionId, 'new') : articleUrl($sessionId, $article, 'edit');
$backUrl = $isNew ? url($sessionId) : articleUrl($sessionId, $article);

require VIEWS . '/partials/head.php';
?>
<div class="editor-page" x-data="editor(<?= e(json_encode($state, JSON_UNESCAPED_UNICODE)) ?>)">
<form method="post" action="<?= e($action) ?>" id="editor-form">
    <?= csrfField() ?>
    <input type="hidden" name="image_url" :value="imageUrl">
    <input type="hidden" name="image_author" :value="imageAuthor">
    <input type="hidden" name="image_author_url" :value="imageAuthorUrl">

    <header class="editor-bar">
        <a href="<?= e($backUrl) ?>" aria-label="Zurück, ohne zu speichern">← Zurück</a>
        <span class="title"><b><?= $isNew ? 'Neuer Artikel' : 'Meine Website' ?></b>
            <?php if (!$isNew): ?><span style="color:#aaa;margin-left:10px"><?= e(fullAddress($sessionId, $article)) ?></span><?php endif; ?>
        </span>
        <button class="btn btn-primary" type="submit">Speichern</button>
    </header>

    <div class="editor-layout">
        <main class="editor-main" :style="'font-family:' + fontCss()">
            <?php if (!empty($formError)): ?>
                <div class="alert alert-error" role="alert"><?= e($formError) ?></div>
            <?php endif; ?>
            <?php if ($isAdmin && !$isNew && !isset($_SESSION['article_secrets'][$article['id']])): ?>
                <div class="alert alert-info">Du bearbeitest als Lehrer:in den Artikel von <?= $article['author'] ?>.</div>
            <?php endif; ?>

            <label class="visually-hidden" for="title">Überschrift</label>
            <input class="title-input" id="title" name="title" type="text" x-model="title" placeholder="Überschrift" maxlength="100" required :style="'color:' + color">
            <label class="visually-hidden" for="description">Unterüberschrift (Teaser)</label>
            <input class="teaser-input" id="description" name="description" type="text" x-model="description" placeholder="Unterüberschrift: Worum geht es in einem Satz?" maxlength="200">

            <div class="image-slot" :class="imageUrl && 'has-image'">
                <template x-if="imageUrl">
                    <img :src="imageUrl" alt="">
                </template>
                <template x-if="!imageUrl">
                    <span>Titelbild</span>
                </template>
                <?php if ($unsplash): ?>
                <div :class="imageUrl ? 'image-actions' : ''">
                    <button class="btn btn-small" type="button" @click="openPhotos()" x-text="imageUrl ? 'Anderes Bild suchen' : 'Bild bei Unsplash suchen'"></button>
                    <button class="btn btn-small" type="button" x-show="imageUrl" @click="imageUrl = ''; imageAuthor = ''; imageAuthorUrl = ''">Entfernen</button>
                </div>
                <?php else: ?>
                <small x-show="!imageUrl">Die Bildersuche ist auf diesem Server nicht eingerichtet.</small>
                <button class="btn btn-small" type="button" x-show="imageUrl" @click="imageUrl = ''; imageAuthor = ''; imageAuthorUrl = ''" style="position:absolute;right:10px;bottom:10px">Entfernen</button>
                <?php endif; ?>
            </div>
            <p class="image-credit" x-show="imageAuthor" x-cloak>Foto von <span x-text="imageAuthor"></span> auf Unsplash</p>

            <div class="toolbar" role="toolbar" aria-label="Text formatieren">
                <button type="button" @mousedown.prevent="toggleBold()" :class="active.bold && 'active'" :aria-pressed="active.bold"><b>B</b> fett</button>
                <button type="button" @mousedown.prevent="toggleHeading()" :class="active.heading && 'active'" :aria-pressed="active.heading">Zwischenüberschrift</button>
                <button type="button" @mousedown.prevent="startMention()">@ Mitschüler:in verlinken</button>
            </div>
            <div class="body-wrap" x-ref="wrap" :style="'--site:' + color">
                <input type="hidden" name="body" :value="body">
                <div class="body-editor" id="body-editor" x-ignore contenteditable="true" role="textbox" aria-multiline="true" aria-label="Text"
                     data-placeholder="Schreib hier deinen Text …"></div>
                <div class="mention-menu" x-show="mention.open && matches().length" x-cloak :style="'top:' + mention.top + 'px;left:' + mention.left + 'px'" @click.outside="mention.open = false">
                    <template x-for="(person, i) in matches()" :key="person.id">
                        <button type="button" :class="i === mention.index && 'active'" @mousedown.prevent="insertMention(person)">
                            <b x-text="person.author"></b><small x-text="person.title"></small>
                        </button>
                    </template>
                </div>
            </div>
            <p class="editor-hint">Markiere Wörter und klicke auf <b>fett</b>. Für eine Zwischenüberschrift klickst du in die Zeile und dann auf „Zwischenüberschrift“.
                Tippe <b>@</b> und den Namen, um auf den Artikel einer Mitschülerin oder eines Mitschülers zu verweisen.</p>
        </main>

        <aside class="editor-side">
            <div class="card">
                <label class="field">
                    <span>Dein Name</span>
                    <input type="text" name="author" value="<?= e($value('author')) ?>" maxlength="40" placeholder="z. B. Lena K." required>
                </label>
                <label class="field" style="margin:0">
                    <span>Name deiner Website</span>
                    <input type="text" name="site_name" x-model="siteName" maxlength="40" placeholder="z. B. Lenas Zukunftsblog">
                </label>
            </div>

            <div class="card">
                <h2>Farbe</h2>
                <div class="swatches">
                    <?php foreach (ARTICLE_COLORS as $hex => $name): ?>
                        <label class="swatch" title="<?= e($name) ?>">
                            <input type="radio" name="color" value="<?= e($hex) ?>" x-model="color">
                            <span style="background:<?= e($hex) ?>"></span>
                            <span class="visually-hidden"><?= e($name) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="card">
                <h2>Schrift</h2>
                <div class="fonts">
                    <?php foreach (ARTICLE_FONTS as $key => $font): ?>
                        <label class="font-option" style="font-family:<?= e($font['css']) ?>">
                            <input type="radio" name="font" value="<?= e($key) ?>" x-model="font">
                            <b>Aa</b><small><?= e($font['label']) ?></small>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="card">
                <h2>Aufgabe</h2>
                <ul class="checklist">
                    <li><span :class="title && description ? 'ok' : 'open'" x-text="title && description ? '✓' : '○'"></span> Überschrift und Unterüberschrift</li>
                    <li><span :class="sentences() >= minSentences ? 'ok' : 'open'" x-text="sentences() >= minSentences ? '✓' : '○'"></span> <span x-text="sentences() + ' Sätze (mind. ' + minSentences + ')'"></span></li>
                    <li x-show="minLinks > 0"><span :class="links() >= minLinks ? 'ok' : 'open'" x-text="links() >= minLinks ? '✓' : '○'"></span> <span x-text="links() + ' Verweise auf andere (mind. ' + minLinks + ')'"></span></li>
                    <li><span :class="imageUrl ? 'ok' : 'open'" x-text="imageUrl ? '✓' : '○'"></span> Titelbild</li>
                </ul>
            </div>

            <div class="card">
                <label class="check">
                    <input type="checkbox" name="ai_used" value="1" <?= ($article['ai_used'] ?? 'no') === 'yes' ? 'checked' : '' ?>>
                    <span>Ich habe beim Schreiben KI benutzt <span class="muted small">(wird am Artikel angezeigt)</span></span>
                </label>
            </div>

            <button class="btn btn-primary" type="submit" style="height:40px">Speichern</button>
        </aside>
    </div>
</form>

<?php if ($unsplash): ?>
<div class="modal-bg" x-show="photos.open" x-cloak @keydown.escape.window="photos.open = false" @click.self="photos.open = false">
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="photo-title">
        <h2 id="photo-title">Titelbild bei Unsplash suchen</h2>
        <form class="inline-form" @submit.prevent="searchPhotos()">
            <label class="visually-hidden" for="photo-q">Suchbegriff für das Bild</label>
            <input id="photo-q" type="text" x-model="photos.query" placeholder="z. B. Klassenzimmer" x-ref="photoQuery">
            <button class="btn btn-primary" type="submit">Suchen</button>
            <button class="btn" type="button" @click="photos.open = false">Schließen</button>
        </form>
        <p class="muted small" x-show="photos.message" x-text="photos.message"></p>
        <div class="photo-grid">
            <template x-for="photo in photos.results" :key="photo.id">
                <button type="button" @click="choosePhoto(photo)">
                    <img :src="photo.thumb" :alt="photo.alt">
                    <span x-text="photo.author"></span>
                </button>
            </template>
        </div>
        <p class="muted small" style="margin-top:12px">Fotos von <a href="https://unsplash.com/?utm_source=suchly&amp;utm_medium=referral" target="_blank" rel="noopener">Unsplash</a>, frei verwendbar. Der Name der Fotografin oder des Fotografen wird unter dem Bild angezeigt.</p>
    </div>
</div>
<?php endif; ?>
</div>

<script>
const FONT_CSS = <?= json_encode(array_map(fn($f) => $f['css'], ARTICLE_FONTS)) ?>;
const API_UNSPLASH = <?= json_encode(baseUrl() . '/api/unsplash') ?>;

// Converts between the Markdown that is saved and the HTML shown in the text field.
// Only what Suchly shows on the website: paragraphs, "## heading", **bold**, *italic*, links and mentions [Name](@id).
function escapeHtml(text) {
    return text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}
function mentionTag(name, id) {
    return '<span class="mention" contenteditable="false" data-id="' + id + '">' + name + '</span>';
}
function inlineToHtml(text) {
    return escapeHtml(text)
        .replace(/\[([^\]\n]+)\]\(@([a-z0-9]{5})\)/g, (m, name, id) => mentionTag(name, id))
        .replace(/\[([^\]\n]+)\]\((https?:\/\/[^)\s]+)\)/g, '<a href="$2">$1</a>')
        .replace(/\*\*(.+?)\*\*/g, '<b>$1</b>')
        .replace(/(^|[^\w*])\*(\S[^*\n]*?)\*(?!\w)/g, '$1<i>$2</i>')
        .replace(/\n/g, '<br>');
}
function markdownToHtml(markdown) {
    let html = '';
    for (let block of markdown.replace(/\r/g, '').split(/\n\s*\n/)) {
        block = block.trim();
        if (!block) continue;
        const heading = block.match(/^#{1,6}\s*([^\n]*)\n?([\s\S]*)$/);
        if (heading) {
            html += '<h2>' + inlineToHtml(heading[1]) + '</h2>';
            block = heading[2].trim();
            if (!block) continue;
        }
        html += '<p>' + inlineToHtml(block) + '</p>';
    }
    return html;
}
// Puts spaces outside the markers: "** fett **" would not work in Markdown.
function wrapMarker(marker, text) {
    if (!text.trim()) return text;
    return text.match(/^\s*/)[0] + marker + text.trim() + marker + text.match(/\s*$/)[0];
}
function inlineToMarkdown(node) {
    let out = '';
    for (const child of node.childNodes) {
        if (child.nodeType === 3) { out += child.nodeValue.replace(/\u00a0/g, ' '); continue; }
        if (child.nodeType !== 1) continue;
        const tag = child.tagName;
        if (child.classList.contains('mention')) out += '[' + child.textContent.replace(/[\[\]]/g, '').trim() + '](@' + child.dataset.id + ')';
        else if (tag === 'BR') out += '\n';
        else if (tag === 'B' || tag === 'STRONG') out += wrapMarker('**', inlineToMarkdown(child));
        else if (tag === 'I' || tag === 'EM') out += wrapMarker('*', inlineToMarkdown(child));
        else if (tag === 'A' && /^https?:\/\//.test(child.getAttribute('href') || '')) out += '[' + inlineToMarkdown(child) + '](' + child.getAttribute('href') + ')';
        else if (/^(P|DIV|LI|H[1-6])$/.test(tag)) out += '\n' + inlineToMarkdown(child);
        else out += inlineToMarkdown(child);
    }
    return out;
}
function htmlToMarkdown(root) {
    const blocks = [];
    let loose = '';
    const flush = () => { if (loose.trim()) blocks.push(loose.trim()); loose = ''; };
    for (const child of root.childNodes) {
        if (child.nodeType === 1 && /^(P|DIV|H[1-6]|BLOCKQUOTE|UL|OL|PRE)$/.test(child.tagName)) {
            flush();
            const text = inlineToMarkdown(child).trim();
            if (!text) continue;
            blocks.push(/^H/.test(child.tagName) ? '## ' + text.replace(/\s*\n\s*/g, ' ').replace(/\*\*/g, '') : text);
        } else {
            loose += inlineToMarkdown({ childNodes: [child] });
        }
    }
    flush();
    return blocks.join('\n\n');
}

function editor(state) {
    return {
        ...state,
        mention: { open: false, node: null, start: 0, end: 0, query: '', index: 0, top: 40, left: 12 },
        active: { bold: false, heading: false },
        photos: { open: false, query: '', results: [], message: '' },

        fontCss() { return FONT_CSS[this.font] || 'Arial, sans-serif'; },

        // Sentences with at least 3 words; headings do not count.
        sentences() {
            const text = this.body
                .replace(/\[([^\]\n]+)\]\((?:@[a-z0-9]{5}|https?:\/\/[^)\s]+)\)/g, '$1')
                .replace(/^#{1,6}.*$/gm, '')
                .replace(/\*\*/g, '');
            return text.split(/(?<=[.!?])\s+|\n+/)
                .map(s => s.trim())
                .filter(s => s.split(/\s+/).filter(Boolean).length >= 3 || s.length >= 15).length;
        },
        links() {
            const ids = [...this.body.matchAll(/\]\(@([a-z0-9]{5})\)/g)].map(m => m[1]);
            return new Set(ids.filter(id => this.people.some(p => p.id === id))).size;
        },

        // The text field shows the formatting directly (contenteditable).
        // "body" always holds the same text as Markdown; only that is saved.
        init() {
            const ed = this.editorEl();
            ed.innerHTML = markdownToHtml(this.body);
            document.execCommand('defaultParagraphSeparator', false, 'p');
            ed.addEventListener('input', () => {
                // Text typed into the empty field gets its own paragraph.
                if (ed.firstChild && ed.firstChild.nodeType === 3) document.execCommand('formatBlock', false, 'p');
                if (ed.innerHTML === '<br>' || ed.innerHTML === '<p><br></p>') ed.innerHTML = '';
                this.sync();
                this.checkMention();
            });
            ed.addEventListener('keydown', e => this.mentionKeys(e));
            ed.addEventListener('click', () => this.checkMention());
            // Pasted text arrives as plain text (no colours or fonts from other websites).
            // Markdown from an AI chat (**bold**, ## heading) becomes formatting right away.
            ed.addEventListener('paste', e => {
                e.preventDefault();
                const text = e.clipboardData.getData('text/plain').replace(/\r/g, '');
                document.execCommand('insertHTML', false, text.includes('\n') ? markdownToHtml(text) : inlineToHtml(text));
                this.sync();
            });
            ed.addEventListener('drop', e => e.preventDefault());
            document.addEventListener('selectionchange', () => this.updateActive());
            this.sync();
        },
        // The field is outside of Alpine (x-ignore), so it is found by its id.
        editorEl() { return document.getElementById('body-editor'); },
        sync() { this.body = htmlToMarkdown(this.editorEl()); },
        inEditor() {
            const sel = window.getSelection();
            return sel.rangeCount > 0 && this.editorEl().contains(sel.anchorNode);
        },
        updateActive() {
            if (!this.inEditor()) return;
            this.active.bold = document.queryCommandState('bold');
            this.active.heading = /^h[1-6]$/i.test(document.queryCommandValue('formatBlock'));
        },
        focusEditor() {
            if (!this.inEditor()) this.editorEl().focus();
        },

        // Toolbar
        toggleBold() {
            this.focusEditor();
            document.execCommand('bold');
            this.sync();
            this.updateActive();
        },
        toggleHeading() {
            this.focusEditor();
            document.execCommand('formatBlock', false, this.active.heading ? 'p' : 'h2');
            this.sync();
            this.updateActive();
        },
        startMention() {
            this.focusEditor();
            const sel = window.getSelection();
            const node = sel.anchorNode;
            const before = node && node.nodeType === 3 ? node.nodeValue.slice(0, sel.anchorOffset) : '';
            document.execCommand('insertText', false, before && !/\s$/.test(before) ? ' @' : '@');
            this.checkMention();
        },

        // "@" autocomplete: looks at the text right before the cursor.
        checkMention() {
            const sel = window.getSelection();
            const node = sel.anchorNode;
            if (!this.inEditor() || !sel.isCollapsed || node.nodeType !== 3) { this.mention.open = false; return; }
            const before = node.nodeValue.slice(0, sel.anchorOffset);
            const match = before.match(/(^|\s)@([\p{L}\d-]*)$/u);
            if (!match) { this.mention.open = false; return; }
            const caret = sel.getRangeAt(0).getBoundingClientRect();
            const wrap = this.$refs.wrap.getBoundingClientRect();
            this.mention = {
                open: true,
                node: node,
                start: sel.anchorOffset - match[2].length - 1,
                end: sel.anchorOffset,
                query: match[2].toLowerCase(),
                index: 0,
                top: caret.bottom - wrap.top + 4,
                left: Math.max(0, Math.min(caret.left - wrap.left, wrap.width - 270)),
            };
        },
        // Names that start with the typed letters first, then matches in the title.
        matches() {
            const q = this.mention.query;
            const byName = this.people.filter(p => !q || p.author.toLowerCase().split(/\s+/).some(w => w.startsWith(q)));
            const byTitle = q ? this.people.filter(p => !byName.includes(p) && p.title.toLowerCase().includes(q)) : [];
            return byName.concat(byTitle).slice(0, 8);
        },
        mentionKeys(event) {
            if (!this.mention.open || !this.matches().length) return;
            if (event.key === 'ArrowDown') { this.mention.index = (this.mention.index + 1) % this.matches().length; event.preventDefault(); }
            if (event.key === 'ArrowUp') { this.mention.index = (this.mention.index + this.matches().length - 1) % this.matches().length; event.preventDefault(); }
            if (event.key === 'Enter' || event.key === 'Tab') { this.insertMention(this.matches()[this.mention.index]); event.preventDefault(); }
            if (event.key === 'Escape') { this.mention.open = false; }
        },
        // Replaces "@Na" with a name tag that is deleted as a whole.
        insertMention(person) {
            const range = document.createRange();
            range.setStart(this.mention.node, this.mention.start);
            range.setEnd(this.mention.node, this.mention.end);
            range.deleteContents();
            const tag = document.createElement('span');
            tag.className = 'mention';
            tag.contentEditable = 'false';
            tag.dataset.id = person.id;
            tag.textContent = person.name;
            const space = document.createTextNode('\u00a0');
            range.insertNode(space);
            range.insertNode(tag);
            // Cursor after the space, so typing goes on normally.
            const sel = window.getSelection();
            sel.removeAllRanges();
            sel.setPosition(space, 1);
            this.mention.open = false;
            this.sync();
        },

        // Unsplash
        openPhotos() {
            this.photos.open = true;
            if (!this.photos.query) this.photos.query = this.title.split(' ').slice(0, 3).join(' ');
            this.$nextTick(() => this.$refs.photoQuery && this.$refs.photoQuery.focus());
        },
        async searchPhotos() {
            if (!this.photos.query) return;
            this.photos.message = 'Suche …';
            try {
                const response = await fetch(API_UNSPLASH + '?q=' + encodeURIComponent(this.photos.query));
                const data = await response.json();
                this.photos.results = data.results || [];
                this.photos.message = data.error || (this.photos.results.length ? '' : 'Keine Bilder gefunden.');
            } catch (e) {
                this.photos.message = 'Die Bildersuche ist gerade nicht erreichbar.';
            }
        },
        choosePhoto(photo) {
            this.imageUrl = photo.url;
            this.imageAuthor = photo.author;
            this.imageAuthorUrl = photo.author_url;
            this.photos.open = false;
            // Unsplash wants to know which photos are used.
            fetch(API_UNSPLASH + '?download=' + encodeURIComponent(photo.download));
        },
    };
}
</script>
</body>
</html>
