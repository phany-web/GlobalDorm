<template>
    <button
        ref="triggerRef"
        v-bind="restAttrs"
        type="button"
        role="combobox"
        aria-haspopup="listbox"
        :aria-expanded="open ? 'true' : 'false'"
        :aria-controls="open ? listId : undefined"
        :aria-activedescendant="open && activeIndex >= 0 ? optionId(activeIndex) : undefined"
        :class="[attrs.class, 'select text-left']"
        :style="attrs.style"
        :disabled="disabled"
        @click="toggle"
        @keydown="onKeydown"
        @blur="hide()"
    >
        <slot name="value" :item="selected" :label="selectedLabel">
            <span class="block truncate" :class="{ 'text-slate-400 dark:text-slate-500': !selected }">
                {{ selectedLabel }}
            </span>
        </slot>
    </button>

    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-100 ease-out"
            enter-from-class="opacity-0 translate-y-1"
            leave-active-class="transition duration-75 ease-in"
            leave-to-class="opacity-0 translate-y-1"
        >
            <div
                v-if="open"
                :id="listId"
                ref="panelRef"
                role="listbox"
                class="scrollbar-thin fixed z-[60] overflow-y-auto overscroll-contain rounded-xl border border-slate-200/90 bg-white p-1 shadow-card-hover dark:border-white/10 dark:bg-surface-dark"
                :style="panelStyle"
                :aria-label="attrs['aria-label']"
                @mousedown.prevent
            >
                <button
                    v-for="(item, index) in items"
                    :id="optionId(index)"
                    :key="`${index}-${item.value}`"
                    type="button"
                    role="option"
                    :aria-selected="index === selectedIndex ? 'true' : 'false'"
                    :disabled="item.disabled"
                    class="flex min-h-11 w-full items-center justify-between gap-2 rounded-lg px-3 text-left text-sm transition-colors"
                    :class="[
                        index === activeIndex
                            ? 'bg-brand-50 text-brand-900 dark:bg-white/10 dark:text-white'
                            : 'text-slate-700 dark:text-slate-200',
                        index === selectedIndex ? 'font-semibold' : '',
                        item.disabled ? 'cursor-not-allowed opacity-40' : 'cursor-pointer',
                    ]"
                    @click="choose(item)"
                >
                    <span class="flex min-w-0 items-center gap-2">
                        <slot name="option" :item="item" :index="index" />
                        <span class="truncate">{{ item.label }}</span>
                    </span>
                    <Check
                        v-if="index === selectedIndex"
                        class="h-4 w-4 shrink-0 text-brand-600 dark:text-brand-300"
                    />
                </button>

                <p v-if="!items.length" class="px-3 py-2.5 text-xs text-slate-400">—</p>
            </div>
        </Transition>
    </Teleport>
</template>

<script setup>
import { Fragment, computed, nextTick, onBeforeUnmount, ref, useAttrs, useId, useSlots, watch } from 'vue';
import { Check } from '@lucide/vue';

/*
|--------------------------------------------------------------------------
| The option list, drawn by the app instead of the operating system
|--------------------------------------------------------------------------
| A native <select> hands its popup to the OS: on a phone it opens as a white
| sheet with 48px rows over a dark page, in a font nobody chose, with no way to
| tick the row that is already chosen, no truncation, and no relationship to
| the field it came from.
|
| So the trigger stays exactly what the pages already style (`class="input"`,
| plus `.select` from app.css, which brings the chevron, the hover border and
| the focus ring), and only the list is ours: teleported to <body> so no
| dialog, table or overflow-hidden card can clip it, 44px rows, the chosen row
| ticked, and a panel that flips above the field and scrolls inside itself when
| a short screen or the phone keyboard leaves it nowhere to go.
|
| The options are still written as options, so migrating a page is one word:
|
|   <select v-model="form.gender" class="input">   <AppSelect v-model="form.gender" class="input">
|     <option value="male">Male</option>             <option value="male">Male</option>
|   </select>                                      </AppSelect>
|
| v-model (including .number and .trim), `change`, `disabled` and `id` - so a
| <label for> still focuses the field - all behave as they did.
|
| Two optional slots draw something other than words, which is what the two
| switches in the corner of every page need: `#value="{ item }"` replaces what
| the closed field shows - the theme switch puts the mode's icon there, the
| language switch its flag - and `#option="{ item }"` puts the same mark on
| every row. The <option> children still define the list either way; the slots
| only decorate it, so keyboard, type-ahead and the tick beside the chosen row
| are untouched.
*/
defineOptions({ inheritAttrs: false });

const props = defineProps({
    modelValue: { type: [String, Number, Boolean], default: '' },
    disabled: { type: Boolean, default: false },
    /** Shown when nothing is chosen and no option stands for "". */
    placeholder: { type: String, default: '' },
    /** `v-model.number` / `v-model.trim` arrive here, as they do on a DOM node. */
    modelModifiers: { type: Object, default: () => ({}) },
});

const emit = defineEmits(['update:modelValue', 'change']);

const attrs = useAttrs();
const slots = useSlots();

/** Everything but `class`/`style`, which are merged onto the trigger by hand. */
const restAttrs = computed(() => {
    const { class: _class, style: _style, ...rest } = attrs;

    return rest;
});

/* -------------------------------------------------------------- the options */

/** The text inside an <option>, however the template happened to nest it. */
function textOf(vnode) {
    if (vnode === null || vnode === undefined || typeof vnode === 'boolean') return '';
    if (typeof vnode === 'string' || typeof vnode === 'number') return String(vnode);
    if (Array.isArray(vnode)) return vnode.map(textOf).join('');
    if (typeof vnode.children === 'string') return vnode.children;
    if (Array.isArray(vnode.children)) return vnode.children.map(textOf).join('');

    return '';
}

/** Template newlines and indentation are not part of a label. */
const clean = (label) => String(label ?? '').replace(/\s+/g, ' ').trim();

/*
| The <option> children are read, never mounted - the list is ours to draw. A
| `v-for` arrives wrapped in a Fragment, which is why the walk looks inside it.
*/
const items = computed(() => {
    const out = [];

    const visit = (vnodes) => {
        for (const vnode of vnodes || []) {
            if (!vnode || typeof vnode !== 'object') continue;

            if (Array.isArray(vnode)) {
                visit(vnode);
                continue;
            }

            if (vnode.type === Fragment) {
                visit(vnode.children);
                continue;
            }

            if (vnode.type !== 'option') continue;

            const label = clean(textOf(vnode));
            const value = vnode.props && 'value' in vnode.props ? vnode.props.value : label;
            const off = vnode.props?.disabled;

            out.push({ value, label, disabled: off !== undefined && off !== false });
        }
    };

    visit(slots.default ? slots.default() : []);

    return out;
});

const same = (a, b) => String(a ?? '') === String(b ?? '');

const selectedIndex = computed(() => items.value.findIndex((item) => same(item.value, props.modelValue)));
const selected = computed(() => items.value[selectedIndex.value] || null);
const selectedLabel = computed(() => (selected.value ? selected.value.label : props.placeholder || '—'));

/* ------------------------------------------------------------- open & place */

const open = ref(false);
const activeIndex = ref(-1);
const triggerRef = ref(null);
const panelRef = ref(null);
const panelStyle = ref({});

/** When the list was last opened, so a stray click cannot close it instantly. */
let openedAt = 0;

const uid = useId();
const listId = `app-select-${uid}`;
const optionId = (index) => `${listId}-${index}`;

/*
| The panel is `position: fixed`, so it is measured against the trigger's place
| on screen: as wide as the field (never narrower than a thumb's worth), kept
| 8px inside the viewport, below the field when there is room and above it when
| the bottom of the screen - or the phone keyboard - says otherwise.
*/
function place() {
    const trigger = triggerRef.value;
    const panel = panelRef.value;
    if (!trigger || !panel) return;

    const rect = trigger.getBoundingClientRect();
    const gap = 6;
    const margin = 8;
    const vw = window.innerWidth || document.documentElement.clientWidth;
    const vh = window.innerHeight || document.documentElement.clientHeight;

    const wanted = Math.min(panel.scrollHeight || 0, Math.min(vh * 0.6, 320));
    const below = vh - rect.bottom - gap - margin;
    const above = rect.top - gap - margin;
    const dropUp = below < Math.min(wanted, 180) && above > below;

    const maxHeight = Math.max(96, Math.min(wanted, dropUp ? above : below));
    const top = dropUp
        ? Math.max(margin, rect.top - gap - maxHeight)
        : Math.min(rect.bottom + gap, vh - margin - maxHeight);

    const width = Math.min(Math.max(rect.width, 176), vw - margin * 2);
    const left = Math.min(Math.max(margin, rect.left), vw - margin - width);

    panelStyle.value = {
        top: `${Math.round(top)}px`,
        left: `${Math.round(left)}px`,
        width: `${Math.round(width)}px`,
        maxHeight: `${Math.round(maxHeight)}px`,
    };
}

/** A long list opens on the row that is chosen, not on row one. */
function scrollActiveIntoView() {
    const panel = panelRef.value;
    const active = activeIndex.value >= 0 ? document.getElementById(optionId(activeIndex.value)) : null;
    if (!panel || !active) return;

    const top = active.offsetTop;
    const bottom = top + active.offsetHeight;

    if (top < panel.scrollTop) panel.scrollTop = top;
    else if (bottom > panel.scrollTop + panel.clientHeight) panel.scrollTop = bottom - panel.clientHeight;
}

async function show(index = selectedIndex.value >= 0 ? selectedIndex.value : 0) {
    if (props.disabled) return;

    activeIndex.value = index >= 0 ? index : 0;
    open.value = true;
    openedAt = Date.now();

    await nextTick();
    place();
    scrollActiveIntoView();
}

function hide({ focus = false } = {}) {
    if (!open.value) return;

    open.value = false;
    if (focus) triggerRef.value?.focus();
}

/*
| Enter and Space are handled on keydown and prevented there, which is what
| stops the button's own click from following behind them. The timestamp is the
| belt to that braces: a click that arrives in the same breath as the key that
| opened the list closes it, and the field would look like it never opened.
*/
function toggle() {
    if (open.value) {
        if (Date.now() - openedAt < 200) return;
        hide({ focus: true });
    } else {
        show();
    }
}

/* --------------------------------------------------------------- choosing */

/** `v-model.number` and `v-model.trim`, applied the way Vue applies them. */
function applyModifiers(value) {
    const modifiers = props.modelModifiers || {};
    let out = value;

    if (modifiers.trim && typeof out === 'string') out = out.trim();
    if (modifiers.number) {
        const parsed = parseFloat(out);
        if (!Number.isNaN(parsed)) out = parsed;
    }

    return out;
}

function choose(item) {
    if (!item || item.disabled) return;

    const value = applyModifiers(item.value);
    hide({ focus: true });

    if (same(value, props.modelValue)) return;

    emit('update:modelValue', value);
    emit('change', value);
}

function setActive(index) {
    const total = items.value.length;
    if (!total) return;

    activeIndex.value = Math.min(Math.max(0, index), total - 1);
    scrollActiveIntoView();
}

/** Up or down, stepping over the rows a page has disabled. */
function move(step) {
    const total = items.value.length;
    if (!total) return;

    let index = activeIndex.value;

    for (let i = 0; i < total; i += 1) {
        index = (index + step + total) % total;
        if (!items.value[index].disabled) {
            setActive(index);
            return;
        }
    }
}

/* Type-ahead: the first letters of a row, the way a native select answers. */
let typed = '';
let typedAt = 0;

function typeAhead(char) {
    const now = Date.now();
    typed = now - typedAt > 600 ? char.toLowerCase() : typed + char.toLowerCase();
    typedAt = now;

    const match = items.value.findIndex((item) => item.label.toLowerCase().startsWith(typed));
    if (match < 0) return;

    if (open.value) setActive(match);
    else show(match);
}

function onKeydown(event) {
    if (props.disabled) return;

    const key = event.key;

    if (!open.value) {
        if (key === 'ArrowDown' || key === 'ArrowUp' || key === 'Enter' || key === ' ') {
            event.preventDefault();
            show(key === 'ArrowUp' ? items.value.length - 1 : undefined);
            return;
        }

        if (key.length === 1) typeAhead(key);
        return;
    }

    switch (key) {
        case 'Escape':
            event.preventDefault();
            hide({ focus: true });
            break;
        case 'Tab':
            hide();
            break;
        case 'Enter':
        case ' ':
            event.preventDefault();
            choose(items.value[activeIndex.value]);
            break;
        case 'ArrowDown':
            event.preventDefault();
            move(1);
            break;
        case 'ArrowUp':
            event.preventDefault();
            move(-1);
            break;
        case 'Home':
            event.preventDefault();
            setActive(0);
            break;
        case 'End':
            event.preventDefault();
            setActive(items.value.length - 1);
            break;
        default:
            if (key.length === 1) typeAhead(key);
    }
}

/* ------------------------------------------------------------------ wiring */

function onPointerDown(event) {
    if (triggerRef.value?.contains(event.target) || panelRef.value?.contains(event.target)) return;

    hide();
}

function bind(isOpen) {
    if (!import.meta.client) return;

    const method = isOpen ? 'addEventListener' : 'removeEventListener';

    document[method]('pointerdown', onPointerDown, true);
    // Capture, so a dialog the field sits in keeps the panel glued to it while it scrolls.
    window[method]('scroll', place, true);
    window[method]('resize', place);
}

watch(open, bind);

onBeforeUnmount(() => bind(false));
</script>
