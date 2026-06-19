<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Design Editor</title>
    @include('partials.assets')
    <script defer src="https://cdn.jsdelivr.net/npm/fabric@5.3.0/dist/fabric.min.js"></script>
</head>
<body class="editor-body">
    <form
        class="design-editor"
        action="{{ $design ? route('designs.update', $design) : route('designs.store') }}"
        method="POST"
        data-design-editor
    >
        @csrf
        @if ($design)
            @method('PUT')
        @endif

        <input type="hidden" name="template_key" value="{{ $template['key'] }}" data-template-key>
        <input type="hidden" name="paper_size" value="{{ $design->paper_size ?? (str_contains($template['paper'], 'A4') ? 'A4' : 'US-Letter') }}" data-paper-size>
        <input type="hidden" name="orientation" value="{{ $design->orientation ?? 'Landscape' }}" data-orientation>
        <input type="hidden" name="settings_json" value='@json($settings)' data-settings-json>

        <header class="editor-topbar">
            <a href="{{ route('designs.index') }}">Close</a>
            <input name="name" value="{{ old('name', $design->name ?? $template['name'].' Draft') }}" placeholder="Design name" required>
            <span data-save-state>{{ $design ? 'Saved design' : 'New draft' }}</span>
            <button class="ghost-btn" type="button" data-reset-design>Reset</button>
            <button class="ghost-btn" type="button" data-print-design>Print</button>
            <button class="danger-btn" type="submit">Save</button>
        </header>

        <aside class="editor-tools" aria-label="Design tools">
            @foreach ([
                ['key' => 'templates', 'label' => 'Templates'],
                ['key' => 'text', 'label' => 'Text'],
                ['key' => 'colors', 'label' => 'Colors'],
                ['key' => 'elements', 'label' => 'Elements'],
                ['key' => 'document', 'label' => 'Document'],
            ] as $tool)
                <button class="{{ $loop->first ? 'active' : '' }}" type="button" data-tool="{{ $tool['key'] }}">
                    <span>{{ mb_substr($tool['label'], 0, 1) }}</span>
                    {{ $tool['label'] }}
                </button>
            @endforeach
        </aside>

        <aside class="template-strip design-properties">
            <section class="property-panel active" data-panel="templates">
                <div class="strip-head">
                    <strong>{{ strtoupper($template['paper']) }}</strong>
                    <a href="{{ route('designs.create') }}">ALL</a>
                </div>
                <div class="template-picker">
                    @foreach ($templates as $candidate)
                        <a class="mini-template {{ $candidate['key'] === $template['key'] ? 'active' : '' }} {{ $candidate['border'] ?? 'classic' }}" href="{{ route('designs.editor', ['template' => $candidate['key']]) }}" style="--design-accent: {{ $candidate['accent'] }}; background: {{ $candidate['background'] ?? '#ffffff' }}">
                            @if (($candidate['border'] ?? 'classic') === 'classic')
                                <span class="ribbon left"></span>
                            @endif
                            <strong>{{ $candidate['content']['title'] ?? 'SERTIFIKAT' }}</strong>
                            <small>{{ $candidate['name'] }}</small>
                        </a>
                    @endforeach
                </div>
            </section>

            <section class="property-panel" data-panel="text">
                <div class="strip-head"><strong>TEXT</strong></div>
                <div class="background-upload">
                    <strong>Canvas Text</strong>
                    <button class="ghost-btn" type="button" data-fabric-add-text>Add Text Layer</button>
                </div>
                @foreach ([
                    'brand' => 'Brand',
                    'title' => 'Title',
                    'recipient_label' => 'Recipient Label',
                    'recipient_name' => 'Recipient Name',
                    'description' => 'Description',
                    'program' => 'Program',
                    'issuer' => 'Signature Label',
                    'issue_date' => 'Date Label',
                    'qr_label' => 'QR Label',
                ] as $field => $label)
                    <label>{{ $label }}
                        <input data-setting="content.{{ $field }}" value="{{ $settings['content'][$field] ?? '' }}">
                    </label>
                @endforeach
            </section>

            <section class="property-panel" data-panel="colors">
                <div class="strip-head"><strong>COLORS</strong></div>
                <label>Accent
                    <input type="color" data-setting="accent" value="{{ $settings['accent'] }}">
                </label>
                <label>Background
                    <input type="color" data-setting="background" value="{{ $settings['background'] }}">
                </label>
                <label>Main Text
                    <input type="color" data-setting="text" value="{{ $settings['text'] }}">
                </label>
                <label>Muted Text
                    <input type="color" data-setting="muted" value="{{ $settings['muted'] }}">
                </label>
            </section>

            <section class="property-panel" data-panel="elements">
                <div class="strip-head"><strong>ELEMENTS</strong></div>
                <label class="toggle-row">
                    <input type="checkbox" data-setting="show_logo" @checked($settings['show_logo'])>
                    Show brand/logo text
                </label>
                <label class="toggle-row">
                    <input type="checkbox" data-setting="show_qr" @checked($settings['show_qr'])>
                    Show QR placeholder
                </label>
                <label>Border Style
                    <select data-setting="border">
                        @foreach (['classic' => 'Classic Ribbon', 'minimal' => 'Minimal Line', 'formal' => 'Formal Frame'] as $value => $label)
                            <option value="{{ $value }}" @selected(($settings['border'] ?? 'classic') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <div class="background-upload">
                    <strong>Background Image</strong>
                    <label class="upload-background-btn">
                        Upload Image
                        <input type="file" accept="image/png,image/jpeg,image/webp" data-background-upload hidden>
                    </label>
                    <button class="ghost-btn" type="button" data-background-remove>Remove Image</button>
                    <small>PNG, JPG, or WebP. Max 1.5 MB.</small>
                </div>
                <div class="background-upload">
                    <strong>Canvas Image</strong>
                    <label class="upload-background-btn">
                        Add Image Layer
                        <input type="file" accept="image/png,image/jpeg,image/webp" data-fabric-image-upload hidden>
                    </label>
                    <small>Move, resize, and rotate image layers on the canvas.</small>
                </div>
                <label>Image Fit
                    <select data-setting="background_fit">
                        @foreach (['cover' => 'Cover', 'contain' => 'Contain', 'stretch' => 'Stretch'] as $value => $label)
                            <option value="{{ $value }}" @selected(($settings['background_fit'] ?? 'cover') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Image Opacity
                    <input type="range" min="0" max="100" data-setting="background_opacity" value="{{ $settings['background_opacity'] ?? 22 }}">
                    <small data-range-value="background_opacity">{{ $settings['background_opacity'] ?? 22 }}</small>
                </label>
            </section>

            <section class="property-panel" data-panel="document">
                <div class="strip-head"><strong>DOCUMENT</strong></div>
                <label>Paper Size
                    <select data-document="paper_size">
                        <option value="US-Letter" @selected(($design->paper_size ?? 'US-Letter') === 'US-Letter')>US-Letter</option>
                        <option value="A4" @selected(($design->paper_size ?? '') === 'A4')>A4</option>
                    </select>
                </label>
                <label>Orientation
                    <select data-document="orientation">
                        <option value="Landscape" @selected(($design->orientation ?? 'Landscape') === 'Landscape')>Landscape</option>
                        <option value="Portrait" @selected(($design->orientation ?? '') === 'Portrait')>Portrait</option>
                    </select>
                </label>
                <label>Font
                    <select data-setting="font">
                        @foreach (['Instrument Sans', 'Georgia', 'Times New Roman', 'Arial'] as $font)
                            <option value="{{ $font }}" @selected(($settings['font'] ?? '') === $font)>{{ $font }}</option>
                        @endforeach
                    </select>
                </label>
            </section>
        </aside>

        <main class="editor-stage">
            <div class="stage-title">
                <span data-paper-label>{{ $design->paper_size ?? (str_contains($template['paper'], 'A4') ? 'A4' : 'US-Letter') }} {{ $design->orientation ?? 'Landscape' }}</span>
                <button type="button" data-fabric-front>Front</button>
                <button type="button" data-fabric-back>Back</button>
                <button type="button" data-fabric-delete>Delete</button>
                <button type="button" data-fabric-export>Export PNG</button>
            </div>

            <section class="fabric-editor-shell">
                <div class="fabric-canvas-wrap">
                    <canvas id="certificate-fabric-canvas" width="960" height="540"></canvas>
                </div>
            </section>
        </main>
    </form>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.querySelector('[data-design-editor]');
            const stateInput = form.querySelector('[data-settings-json]');
            const saveState = form.querySelector('[data-save-state]');
            const paperInput = form.querySelector('[data-paper-size]');
            const orientationInput = form.querySelector('[data-orientation]');
            const paperLabel = form.querySelector('[data-paper-label]');
            const initialState = JSON.parse(stateInput.value);
            const cloneState = (value) => window.structuredClone ? structuredClone(value) : JSON.parse(JSON.stringify(value));
            let state = cloneState(initialState);
            let fabricCanvas = null;
            let fabricBackground = null;
            let fabricReady = false;

            const getValue = (path) => path.split('.').reduce((value, key) => value?.[key], state);
            const setValue = (path, value) => {
                const keys = path.split('.');
                const last = keys.pop();
                const target = keys.reduce((carry, key) => carry[key] ??= {}, state);
                target[last] = value;
            };

            const captureFabricJson = () => {
                if (!fabricCanvas) {
                    return state.fabric_json ?? '';
                }

                const backgroundImage = fabricCanvas.backgroundImage;
                fabricCanvas.backgroundImage = null;
                const json = JSON.stringify(fabricCanvas.toJSON(['field', 'role']));
                fabricCanvas.backgroundImage = backgroundImage;

                return json;
            };

            const syncHiddenState = (dirty = true) => {
                state.fabric_json = captureFabricJson();
                stateInput.value = JSON.stringify(state);
                if (dirty) {
                    saveState.textContent = 'Unsaved changes';
                }
            };

            const fitFabricBackground = (image) => {
                if (!fabricCanvas || !image) {
                    return;
                }

                const widthScale = fabricCanvas.width / image.width;
                const heightScale = fabricCanvas.height / image.height;
                const scale = state.background_fit === 'contain'
                    ? Math.min(widthScale, heightScale)
                    : Math.max(widthScale, heightScale);

                image.set({
                    left: fabricCanvas.width / 2,
                    top: fabricCanvas.height / 2,
                    originX: 'center',
                    originY: 'center',
                    selectable: false,
                    evented: false,
                    opacity: (Number(state.background_opacity) || 0) / 100,
                    scaleX: state.background_fit === 'stretch' ? widthScale : scale,
                    scaleY: state.background_fit === 'stretch' ? heightScale : scale,
                });
            };

            const syncFabricBackground = () => {
                if (!fabricCanvas) {
                    return;
                }

                fabricCanvas.setBackgroundColor(state.background, fabricCanvas.renderAll.bind(fabricCanvas));

                if (!state.background_image) {
                    fabricCanvas.setBackgroundImage(null, fabricCanvas.renderAll.bind(fabricCanvas));
                    fabricBackground = null;
                    return;
                }

                if (fabricBackground?.getSrc?.() === state.background_image) {
                    fitFabricBackground(fabricBackground);
                    fabricCanvas.setBackgroundImage(fabricBackground, fabricCanvas.renderAll.bind(fabricCanvas));
                    return;
                }

                fabric.Image.fromURL(state.background_image, (image) => {
                    fabricBackground = image;
                    fitFabricBackground(image);
                    fabricCanvas.setBackgroundImage(image, fabricCanvas.renderAll.bind(fabricCanvas));
                    syncHiddenState();
                }, { crossOrigin: 'anonymous' });
            };

            const textStyleForField = (field) => ({
                fill: field === 'content.title' ? state.accent : state.text,
                fontFamily: state.font,
                fontSize: {
                    'content.title': state.layout.title_size,
                    'content.recipient_name': state.layout.recipient_size,
                    'content.program': state.layout.program_size,
                }[field] ?? 18,
                fontWeight: ['content.title', 'content.recipient_name', 'content.program'].includes(field) ? 'bold' : 'normal',
                textAlign: 'center',
            });

            const addFabricText = (text, options = {}) => {
                if (!fabricCanvas) {
                    return null;
                }

                const object = new fabric.Textbox(text, {
                    width: options.width ?? 520,
                    left: options.left ?? 220,
                    top: options.top ?? 120,
                    field: options.field ?? '',
                    role: options.role ?? 'text',
                    ...textStyleForField(options.field ?? ''),
                    ...options,
                });

                fabricCanvas.add(object);
                return object;
            };

            const addRibbonObjects = () => {
                const leftRibbon = new fabric.Rect({
                    left: -34,
                    top: 468,
                    width: 110,
                    height: 110,
                    angle: 45,
                    fill: state.accent,
                    opacity: 0.95,
                    role: 'ribbon',
                });
                const rightRibbon = new fabric.Rect({
                    left: 884,
                    top: -68,
                    width: 110,
                    height: 110,
                    angle: 45,
                    fill: state.accent,
                    opacity: 0.95,
                    role: 'ribbon',
                });

                fabricCanvas.add(leftRibbon, rightRibbon);
                fabricCanvas.sendToBack(rightRibbon);
                fabricCanvas.sendToBack(leftRibbon);
            };

            const addFrameObjects = () => {
                const frameOptions = {
                    left: 38,
                    top: 34,
                    width: 884,
                    height: 472,
                    fill: 'transparent',
                    stroke: state.accent,
                    strokeWidth: state.border === 'formal' ? 6 : 3,
                    selectable: false,
                    evented: false,
                    role: 'frame',
                };

                fabricCanvas.add(new fabric.Rect(frameOptions));

                if (state.border === 'formal') {
                    fabricCanvas.add(new fabric.Rect({
                        ...frameOptions,
                        left: 58,
                        top: 54,
                        width: 844,
                        height: 432,
                        strokeWidth: 1.5,
                    }));
                }
            };

            const buildDefaultFabricDesign = () => {
                addFabricText(state.content.brand, { field: 'content.brand', left: 330, top: 34, width: 300, fill: state.accent, fontSize: 18, fontWeight: 'bold', visible: state.show_logo });
                addFabricText(state.content.title, { field: 'content.title', left: 220, top: state.layout.title_y, width: 520 });
                addFabricText(state.content.recipient_label, { field: 'content.recipient_label', left: 270, top: state.layout.recipient_y, width: 420, fill: state.muted, fontSize: 16 });
                addFabricText(state.content.recipient_name, { field: 'content.recipient_name', left: 220, top: state.layout.recipient_y + 34, width: 520 });
                addFabricText(state.content.description, { field: 'content.description', left: 220, top: state.layout.recipient_y + 92, width: 520, fill: state.muted, fontSize: 16 });
                addFabricText(state.content.program, { field: 'content.program', left: 220, top: state.layout.program_y, width: 520 });
                addFabricText(state.content.issuer, { field: 'content.issuer', left: 110, top: state.layout.footer_y, width: 220, fill: state.muted, fontSize: 14 });
                addFabricText(state.content.qr_label, { field: 'content.qr_label', left: 440, top: state.layout.footer_y - 12, width: 80, fill: state.muted, fontSize: 16, visible: state.show_qr });
                addFabricText(state.content.issue_date, { field: 'content.issue_date', left: 630, top: state.layout.footer_y, width: 220, fill: state.muted, fontSize: 14 });
                addFrameObjects();
                addRibbonObjects();
            };

            const syncFabricObjects = () => {
                if (!fabricCanvas || !fabricReady) {
                    return;
                }

                fabricCanvas.getObjects().forEach((object) => {
                    if (object.field) {
                        object.set({
                            text: getValue(object.field) ?? object.text,
                            visible: object.field === 'content.brand' ? state.show_logo : object.field === 'content.qr_label' ? state.show_qr : object.visible,
                            ...textStyleForField(object.field),
                        });
                    }

                    if (object.role === 'ribbon') {
                        object.set({ fill: state.accent, visible: state.border === 'classic' });
                    }

                    if (object.role === 'frame') {
                        object.set({ stroke: state.accent, visible: state.border !== 'classic' });
                    }
                });

                syncFabricBackground();
                fabricCanvas.renderAll();
                syncHiddenState();
            };

            const initFabricEditor = () => {
                if (!window.fabric) {
                    window.alert('Fabric.js belum berhasil dimuat. Cek koneksi internet/CDN.');
                    return;
                }

                fabricCanvas = new fabric.Canvas('certificate-fabric-canvas', {
                    preserveObjectStacking: true,
                    selection: true,
                    backgroundColor: state.background,
                });

                if (state.fabric_json) {
                    fabricCanvas.loadFromJSON(JSON.parse(state.fabric_json), () => {
                        fabricReady = true;
                        syncFabricObjects();
                    });
                } else {
                    buildDefaultFabricDesign();
                    fabricReady = true;
                    syncFabricObjects();
                }

                fabricCanvas.on('object:modified', () => syncHiddenState());
                fabricCanvas.on('object:added', () => syncHiddenState());
                fabricCanvas.on('object:removed', () => syncHiddenState());
            };

            const render = () => {
                paperLabel.textContent = `${paperInput.value} ${orientationInput.value}`;
                form.querySelectorAll('[data-range-value]').forEach((element) => {
                    element.textContent = getValue(element.dataset.rangeValue);
                });
                syncFabricObjects();
            };

            form.querySelectorAll('[data-tool]').forEach((button) => {
                button.addEventListener('click', () => {
                    form.querySelectorAll('[data-tool]').forEach((item) => item.classList.toggle('active', item === button));
                    form.querySelectorAll('[data-panel]').forEach((panel) => panel.classList.toggle('active', panel.dataset.panel === button.dataset.tool));
                });
            });

            form.querySelectorAll('[data-setting]').forEach((input) => {
                input.addEventListener('input', () => {
                    const rawValue = input.type === 'checkbox' ? input.checked : input.value;
                    const value = input.type === 'range' ? Number(rawValue) : rawValue;
                    setValue(input.dataset.setting, value);
                    render();
                });
            });

            form.querySelectorAll('[data-document]').forEach((input) => {
                input.addEventListener('input', () => {
                    const target = input.dataset.document === 'paper_size' ? paperInput : orientationInput;
                    target.value = input.value;
                    render();
                });
            });

            form.querySelector('[data-background-upload]').addEventListener('change', (event) => {
                const file = event.target.files[0];
                if (!file) {
                    return;
                }
                if (file.size > 1.5 * 1024 * 1024) {
                    window.alert('Background image max size is 1.5 MB.');
                    event.target.value = '';
                    return;
                }
                const reader = new FileReader();
                reader.addEventListener('load', () => {
                    state.background_image = reader.result;
                    render();
                });
                reader.readAsDataURL(file);
            });

            form.querySelector('[data-background-remove]').addEventListener('click', () => {
                state.background_image = '';
                form.querySelector('[data-background-upload]').value = '';
                render();
            });

            const addImageLayer = (fileInput) => {
                const file = fileInput.files[0];
                if (!file || !fabricCanvas) {
                    return;
                }
                if (file.size > 1.5 * 1024 * 1024) {
                    window.alert('Image max size is 1.5 MB.');
                    fileInput.value = '';
                    return;
                }
                const reader = new FileReader();
                reader.addEventListener('load', () => {
                    fabric.Image.fromURL(reader.result, (image) => {
                        image.set({ left: 280, top: 140, role: 'image' });
                        image.scaleToWidth(260);
                        fabricCanvas.add(image);
                        fabricCanvas.setActiveObject(image);
                        fabricCanvas.renderAll();
                        syncHiddenState();
                    });
                });
                reader.readAsDataURL(file);
                fileInput.value = '';
            };

            form.querySelector('[data-fabric-image-upload]').addEventListener('change', (event) => addImageLayer(event.target));
            form.querySelector('[data-fabric-add-text]').addEventListener('click', () => {
                const object = addFabricText('New text', { left: 300, top: 240, width: 360, fontSize: 24, fill: state.text });
                fabricCanvas?.setActiveObject(object);
                fabricCanvas?.renderAll();
                syncHiddenState();
            });
            form.querySelector('[data-fabric-delete]').addEventListener('click', () => {
                const active = fabricCanvas?.getActiveObjects() ?? [];
                active.forEach((object) => fabricCanvas.remove(object));
                fabricCanvas?.discardActiveObject();
                fabricCanvas?.renderAll();
                syncHiddenState();
            });
            form.querySelector('[data-fabric-front]').addEventListener('click', () => {
                fabricCanvas?.getActiveObjects().forEach((object) => fabricCanvas.bringToFront(object));
                fabricCanvas?.renderAll();
                syncHiddenState();
            });
            form.querySelector('[data-fabric-back]').addEventListener('click', () => {
                fabricCanvas?.getActiveObjects().forEach((object) => fabricCanvas.sendToBack(object));
                syncFabricBackground();
                fabricCanvas?.renderAll();
                syncHiddenState();
            });
            form.querySelector('[data-fabric-export]').addEventListener('click', () => {
                if (!fabricCanvas) {
                    return;
                }
                const link = document.createElement('a');
                link.download = 'certificate-design.png';
                link.href = fabricCanvas.toDataURL({ format: 'png', multiplier: 2 });
                link.click();
            });
            form.querySelector('[data-reset-design]').addEventListener('click', () => {
                state = cloneState(initialState);
                fabricCanvas?.clear();
                buildDefaultFabricDesign();
                render();
            });
            form.querySelector('[data-print-design]').addEventListener('click', () => window.print());
            form.addEventListener('submit', () => {
                state.fabric_json = captureFabricJson();
                stateInput.value = JSON.stringify(state);
            });

            window.addEventListener('load', initFabricEditor);
        });
    </script>
</body>
</html>
