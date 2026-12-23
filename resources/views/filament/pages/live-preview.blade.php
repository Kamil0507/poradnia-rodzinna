{{--
    Podgląd na żywo obok edytora strony (jak w WordPressie).

    Panel jest schowany, otwiera go przycisk „Podgląd na żywo” w nagłówku.
    Po każdej zmianie w formularzu (pisanie, wybór, kliknięcie przycisku
    bloku) odczekujemy chwilę, odkładamy niezapisany stan do cache
    (storeLivePreview, bez renderowania formularza) i przeładowujemy
    ramkę, zachowując przewinięcie. Nic nie jest zapisywane w bazie.

    wire:ignore: Livewire nie przerysowuje panelu przy kolejnych żądaniach,
    więc ramka i stan Alpine zostają. Style inline, bo panel Filamenta ma
    prekompilowany arkusz.
--}}
<div
    wire:ignore
    x-data="{
        open: localStorage.getItem('cmsLivePreview') === '1',
        device: localStorage.getItem('cmsLivePreviewDevice') || 'laptop',
        widths: { desktop: 1440, laptop: 1280, phone: 390 },
        scale: 1,
        timer: null,
        busy: false,
        pending: false,
        init() {
            this.apply();
            const page = this.$root.closest('.fi-page') || document.body;
            const schedule = (event, delay) => {
                if (! this.open || this.$root.contains(event.target)) return;
                clearTimeout(this.timer);
                this.timer = setTimeout(() => this.refresh(), delay);
            };
            page.addEventListener('input', (e) => schedule(e, 800), true);
            page.addEventListener('change', (e) => schedule(e, 400), true);
            document.addEventListener('click', (e) => schedule(e, 1500), true);
            window.addEventListener('resize', () => this.fit());
        },
        toggle() {
            this.open = ! this.open;
            localStorage.setItem('cmsLivePreview', this.open ? '1' : '0');
            this.apply();
            if (this.open) this.refresh();
        },
        setDevice(name) {
            this.device = name;
            localStorage.setItem('cmsLivePreviewDevice', name);
            this.$nextTick(() => this.fit());
        },
        apply() {
            document.body.classList.toggle('cms-live-open', this.open);
            this.$nextTick(() => this.fit());
        },
        fit() {
            const box = this.$refs.stage;
            if (! box) return;
            this.scale = Math.min(1, box.clientWidth / this.widths[this.device]);
        },
        async refresh() {
            if (this.busy) { this.pending = true; return; }
            this.busy = true;
            try { await $wire.storeLivePreview(); } catch (e) {}
            this.reload();
            this.busy = false;
            if (this.pending) { this.pending = false; this.refresh(); }
        },
        reload() {
            const frame = this.$refs.frame;
            let y = 0;
            try { y = frame.contentWindow.scrollY; } catch (e) {}
            frame.onload = () => { try { frame.contentWindow.scrollTo(0, y); } catch (e) {} };
            try { frame.contentWindow.location.reload(); } catch (e) { frame.src = frame.src; }
        },
    }"
    x-on:cms-live-preview-toggle.window="toggle()"
>
    <style>
        body.cms-live-open .fi-main-ctn {
            margin-inline-end: min(48vw, 56rem);
        }

        .cms-live {
            position: fixed;
            inset-block: 4rem 0;
            inset-inline-end: 0;
            z-index: 30;
            display: flex;
            flex-direction: column;
            width: min(48vw, 56rem);
            border-inline-start: 1px solid rgb(0 0 0 / 12%);
            background: #e9ebee;
        }

        .dark .cms-live {
            border-color: rgb(255 255 255 / 12%);
            background: #18181b;
        }

        .cms-live__bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 0.75rem;
            border-block-end: 1px solid rgb(0 0 0 / 10%);
            background: #fff;
            font-size: 0.8125rem;
        }

        .dark .cms-live__bar {
            background: #27272a;
        }

        .cms-live__title {
            margin-inline-end: auto;
            font-weight: 600;
        }

        .cms-live__btn {
            padding: 0.25rem 0.625rem;
            border: 1px solid rgb(0 0 0 / 15%);
            border-radius: 0.5rem;
            background: transparent;
            color: inherit;
            font: inherit;
            text-decoration: none;
            cursor: pointer;
        }

        .cms-live__btn[aria-pressed='true'] {
            border-color: rgb(217 119 6);
            background: rgb(217 119 6 / 12%);
        }

        .cms-live__stage {
            position: relative;
            flex: 1 1 auto;
            overflow: hidden;
        }

        .cms-live__frame {
            display: block;
            margin-inline: auto;
            border: 0;
            background: #fff;
            transform-origin: 0 0;
        }

        @media (max-width: 1100px) {
            body.cms-live-open .fi-main-ctn {
                margin-inline-end: 0;
            }

            .cms-live {
                width: 100vw;
            }
        }
    </style>

    <aside class="cms-live" x-show="open" x-cloak aria-label="Podgląd na żywo">
        <div class="cms-live__bar">
            <span class="cms-live__title">
                Podgląd na żywo
                <span x-show="busy" style="font-weight: 400; opacity: 0.6">– odświeżam…</span>
            </span>
            <button type="button" class="cms-live__btn" x-on:click="setDevice('desktop')" x-bind:aria-pressed="device === 'desktop'">Komputer</button>
            <button type="button" class="cms-live__btn" x-on:click="setDevice('laptop')" x-bind:aria-pressed="device === 'laptop'">Laptop</button>
            <button type="button" class="cms-live__btn" x-on:click="setDevice('phone')" x-bind:aria-pressed="device === 'phone'">Telefon</button>
            <button type="button" class="cms-live__btn" x-on:click="refresh()">Odśwież</button>
            <a class="cms-live__btn" href="{{ $url }}" target="_blank" rel="noopener">Nowa karta</a>
            <button type="button" class="cms-live__btn" x-on:click="toggle()" aria-label="Zamknij podgląd">✕</button>
        </div>
        <div class="cms-live__stage" x-ref="stage">
            <iframe
                x-ref="frame"
                class="cms-live__frame"
                title="Podgląd strony na żywo"
                src="{{ $url }}"
                loading="lazy"
                x-bind:style="device === 'phone'
                    ? 'width: 390px; height: 100%; transform: none'
                    : `width: ${widths[device]}px; height: ${100 / scale}%; transform: scale(${scale}); margin: 0`"
            ></iframe>
        </div>
    </aside>
</div>
