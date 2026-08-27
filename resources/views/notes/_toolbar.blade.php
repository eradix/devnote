{{-- Formatting toolbar. Every button carries the Markdown it inserts in data attributes,
     so the JS in resources/js/markdown-editor.js stays generic and this file is the one
     place to add a new button. --}}
<div class="markdown-toolbar"
     data-target="{{ $target }}">

    <button type="button" data-line-prefix="# " title="Heading 1"
            class="md-btn font-semibold">H1</button>
    <button type="button" data-line-prefix="## " title="Heading 2"
            class="md-btn font-semibold">H2</button>
    <button type="button" data-line-prefix="### " title="Heading 3"
            class="md-btn font-semibold">H3</button>

    <span class="divider-v"></span>

    <button type="button" data-wrap="**" title="Bold  (Ctrl+B)"
            class="md-btn font-bold">B</button>
    <button type="button" data-wrap="*" title="Italic  (Ctrl+I)"
            class="md-btn italic">I</button>
    <button type="button" data-wrap="~~" title="Strikethrough"
            class="md-btn line-through">S</button>
    <button type="button" data-wrap="==" title="Highlight  (Ctrl+Shift+H)"
            class="md-btn"><mark>H</mark></button>

    <span class="divider-v"></span>

    <button type="button" data-wrap="`" title="Inline code  (Ctrl+E)"
            class="md-btn font-mono">&lt;/&gt;</button>
    <button type="button" data-block="```php&#10;&#10;```" data-cursor-offset="7" title="Code block"
            class="md-btn font-mono">&#123;&#125;</button>

    <span class="divider-v"></span>

    <button type="button" data-link title="Link  (Ctrl+K)" class="md-btn">🔗</button>
    <button type="button" data-image title="Image" class="md-btn">🖼</button>

    <span class="divider-v"></span>

    <button type="button" data-line-prefix="- " title="Bullet list" class="md-btn">•&nbsp;List</button>
    <button type="button" data-line-prefix="1. " title="Numbered list" class="md-btn">1.</button>
    <button type="button" data-line-prefix="- [ ] " title="Task list" class="md-btn">☐</button>
    <button type="button" data-line-prefix="> " title="Quote" class="md-btn">❝</button>

    <span class="divider-v"></span>

    <button type="button" title="Table"
            data-block="| Column | Column |&#10;| --- | --- |&#10;| Value | Value |"
            class="md-btn">Table</button>
    <button type="button" data-block="---" title="Divider" class="md-btn">—</button>

    <button type="button" data-cheatsheet
            class="md-btn ml-auto" title="Markdown cheat sheet">?</button>
</div>

<div data-cheatsheet-panel hidden
     class="cheatsheet">
    <div class="grid gap-x-8 gap-y-1 sm:grid-cols-2 lg:grid-cols-3">
        <div><code>## Heading</code> — section title</div>
        <div><code>**bold**</code> — <strong>bold</strong></div>
        <div><code>*italic*</code> — <em>italic</em></div>
        <div><code>==highlight==</code> — <mark>highlight</mark></div>
        <div><code>~~struck~~</code> — <s>struck</s></div>
        <div><code>`code`</code> — inline code</div>
        <div><code>- item</code> — bullet list</div>
        <div><code>1. item</code> — numbered list</div>
        <div><code>- [ ] task</code> — checkbox</div>
        <div><code>&gt; quote</code> — block quote</div>
        <div><code>[text](url)</code> — link</div>
        <div><code>![alt](url)</code> — image</div>
    </div>
    <p class="mt-3 border-t pt-2" style="border-color: var(--border)">
        Markdown has no syntax for coloured text — <code>==highlight==</code>
        is the closest equivalent. For a code block, put the language after the opening
        backticks (<code>```php</code>) to get syntax colouring.
    </p>
</div>
