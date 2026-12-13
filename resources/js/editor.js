import { basicSetup } from 'codemirror';
import { EditorView, keymap } from '@codemirror/view';
import { EditorState } from '@codemirror/state';
import { php } from '@codemirror/lang-php';
import { javascript } from '@codemirror/lang-javascript';
import { css } from '@codemirror/lang-css';
import { html } from '@codemirror/lang-html';
import { json } from '@codemirror/lang-json';
import { markdown } from '@codemirror/lang-markdown';
import { sql } from '@codemirror/lang-sql';
import { xml } from '@codemirror/lang-xml';

const languages = {
    php: php(),
    js: javascript(),
    css: css(),
    html: html(),
    json: json(),
    md: markdown(),
    sql: sql(),
    xml: xml(),
};

const editorTheme = EditorView.theme({
    '&': {
        height: '100%',
        fontSize: '13px',
        backgroundColor: '#ffffff',
        color: '#1f2a44',
    },
    '.cm-scroller': {
        fontFamily: "'JetBrains Mono', 'Fira Code', Consolas, monospace",
        lineHeight: '1.6',
    },
    '.cm-gutters': {
        backgroundColor: '#f7f8fc',
        color: '#9aa2b6',
        borderRight: '1px solid #e6e9f2',
    },
    '.cm-activeLine': {
        backgroundColor: '#eef1fb',
    },
    '.cm-activeLineGutter': {
        backgroundColor: '#e6ebf9',
    },
});

export function createEditor(host, content, extension, onSave, options = {}) {
    host.innerHTML = '';

    const readOnly = Boolean(options.readOnly);
    const extensions = [
        basicSetup,
        languages[extension] ?? [],
        editorTheme,
    ];

    if (readOnly) {
        extensions.push(EditorState.readOnly.of(true), EditorView.editable.of(false));
    } else {
        extensions.push(keymap.of([
            {
                key: 'Mod-s',
                preventDefault: true,
                run: () => {
                    onSave?.();

                    return true;
                },
            },
        ]));
    }

    const state = EditorState.create({
        doc: content,
        extensions,
    });

    const view = new EditorView({ state, parent: host });
    view.focus();

    return {
        getContent: () => view.state.doc.toString(),
        focus: () => view.focus(),
        destroy: () => view.destroy(),
    };
}
