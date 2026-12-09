<script setup>
import StarterKit from '@tiptap/starter-kit';
import { EditorContent, useEditor } from '@tiptap/vue-3';
import { watch } from 'vue';

// The server sanitizes the HTML again (App\Support\HtmlSanitizer); this editor is only convenience.
const props = defineProps({ modelValue: { type: String, default: '' }, label: { type: String, default: 'Texto' } });
const emit = defineEmits(['update:modelValue']);

const editor = useEditor({
    content: props.modelValue,
    extensions: [StarterKit.configure({ heading: { levels: [2, 3] }, codeBlock: false })],
    editorProps: { attributes: { class: 'prose-store min-h-40 p-3 focus:outline-none', 'aria-label': props.label } },
    onUpdate: ({ editor }) => emit('update:modelValue', editor.getHTML()),
});

watch(
    () => props.modelValue,
    (value) => {
        if (editor.value && editor.value.getHTML() !== value) editor.value.commands.setContent(value ?? '', { emitUpdate: false });
    },
);

const buttons = [
    { label: 'Negrito', text: 'B', run: (e) => e.chain().focus().toggleBold().run(), active: 'bold' },
    { label: 'Itálico', text: 'I', run: (e) => e.chain().focus().toggleItalic().run(), active: 'italic' },
    { label: 'Título', text: 'H2', run: (e) => e.chain().focus().toggleHeading({ level: 2 }).run(), active: 'heading' },
    { label: 'Lista', text: '•', run: (e) => e.chain().focus().toggleBulletList().run(), active: 'bulletList' },
    { label: 'Lista numerada', text: '1.', run: (e) => e.chain().focus().toggleOrderedList().run(), active: 'orderedList' },
];
</script>

<template>
    <div class="rounded border border-line bg-bg">
        <div v-if="editor" class="flex gap-1 border-b border-line p-1" role="toolbar" :aria-label="`Formatação de ${label}`">
            <button
                v-for="b in buttons"
                :key="b.label"
                type="button"
                class="min-h-9 min-w-9 rounded px-2 text-sm font-semibold"
                :class="editor.isActive(b.active) ? 'bg-surface text-brand' : 'hover:bg-surface'"
                :aria-label="b.label"
                :aria-pressed="editor.isActive(b.active)"
                @click="b.run(editor)"
            >
                {{ b.text }}
            </button>
        </div>
        <EditorContent :editor="editor" />
    </div>
</template>