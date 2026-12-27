import * as monaco from 'monaco-editor'
import EditorWorker from 'monaco-editor/esm/vs/editor/editor.worker?worker'
import CssWorker from 'monaco-editor/esm/vs/language/css/css.worker?worker'
import HtmlWorker from 'monaco-editor/esm/vs/language/html/html.worker?worker'
import JsonWorker from 'monaco-editor/esm/vs/language/json/json.worker?worker'
import TypeScriptWorker from 'monaco-editor/esm/vs/language/typescript/ts.worker?worker'
import monokaiTheme from 'monaco-themes/themes/Monokai.json'
import githubLightTheme from 'monaco-themes/themes/GitHub Light.json'
import githubDarkTheme from 'monaco-themes/themes/GitHub Dark.json'

window.MonacoEnvironment = {
    getWorker(_, language) {
        if (language === 'json') return new JsonWorker()
        if (['css', 'scss', 'less'].includes(language)) return new CssWorker()
        if (['html', 'handlebars', 'razor'].includes(language)) return new HtmlWorker()
        if (['typescript', 'javascript'].includes(language)) return new TypeScriptWorker()

        return new EditorWorker()
    },
}

monaco.editor.defineTheme('monokai', monokaiTheme)
monaco.editor.defineTheme('github-light', githubLightTheme)
monaco.editor.defineTheme('github-dark', githubDarkTheme)
window.monaco = monaco
