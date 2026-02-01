/**
 * Markdown Parser for Chat Messages
 * Renders markdown in chat responses
 */

class MarkdownRenderer {
    static render(text) {
        if (!text) return '';
        
        // Escape HTML first
        let html = this.escapeHtml(text);
        
        // Code blocks with syntax highlighting
        html = html.replace(/```(\w+)?\n([\s\S]*?)```/g, (match, lang, code) => {
            const language = lang || 'text';
            const highlighted = this.highlightSyntax(code.trim(), language);
            return `<pre class="code-block"><code class="language-${language}">${highlighted}</code></pre>`;
        });
        
        // Inline code
        html = html.replace(/`([^`]+)`/g, '<code class="inline-code">$1</code>');
        
        // Bold
        html = html.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');
        html = html.replace(/__([^_]+)__/g, '<strong>$1</strong>');
        
        // Italic
        html = html.replace(/\*([^*]+)\*/g, '<em>$1</em>');
        html = html.replace(/_([^_]+)_/g, '<em>$1</em>');
        
        // Links
        html = html.replace(/\[([^\]]+)\]\(([^)]+)\)/g, '<a href="$2" target="_blank" rel="noopener noreferrer">$1</a>');
        
        // Line breaks
        html = html.replace(/\n/g, '<br>');
        
        // Lists
        html = html.replace(/^\* (.+)$/gm, '<li>$1</li>');
        html = html.replace(/(<li>.*<\/li>)/s, '<ul>$1</ul>');
        
        html = html.replace(/^\d+\. (.+)$/gm, '<li>$1</li>');
        html = html.replace(/(<li>.*<\/li>)/s, '<ol>$1</ol>');
        
        return html;
    }
    
    static escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    static highlightSyntax(code, language) {
        // Basic syntax highlighting for common languages
        const escaped = this.escapeHtml(code);
        
        if (language === 'javascript' || language === 'js') {
            return escaped
                .replace(/\b(function|const|let|var|if|else|for|while|return|class|extends|import|export|async|await|try|catch|finally)\b/g, '<span class="keyword">$1</span>')
                .replace(/\b(true|false|null|undefined)\b/g, '<span class="literal">$1</span>')
                .replace(/"([^"]*)"/g, '<span class="string">"$1"</span>')
                .replace(/'([^']*)'/g, '<span class="string">\'$1\'</span>')
                .replace(/\b\d+\b/g, '<span class="number">$&</span>')
                .replace(/(\/\/.*$)/gm, '<span class="comment">$1</span>');
        }
        
        if (language === 'php') {
            return escaped
                .replace(/\b(function|class|public|private|protected|static|return|if|else|foreach|for|while|echo|print|array|string|int|bool)\b/g, '<span class="keyword">$1</span>')
                .replace(/\$[a-zA-Z_][a-zA-Z0-9_]*/g, '<span class="variable">$&</span>')
                .replace(/"([^"]*)"/g, '<span class="string">"$1"</span>')
                .replace(/'([^']*)'/g, '<span class="string">\'$1\'</span>')
                .replace(/(\/\/.*$)/gm, '<span class="comment">$1</span>')
                .replace(/(#.*$)/gm, '<span class="comment">$1</span>');
        }
        
        if (language === 'python') {
            return escaped
                .replace(/\b(def|class|if|else|elif|for|while|return|import|from|try|except|finally|with|as|lambda|yield|pass|break|continue)\b/g, '<span class="keyword">$1</span>')
                .replace(/\b(True|False|None)\b/g, '<span class="literal">$1</span>')
                .replace(/"([^"]*)"/g, '<span class="string">"$1"</span>')
                .replace(/'([^']*)'/g, '<span class="string">\'$1\'</span>')
                .replace(/(#.*$)/gm, '<span class="comment">$1</span>');
        }
        
        if (language === 'html' || language === 'xml') {
            return escaped
                .replace(/&lt;(\/?)([a-zA-Z][a-zA-Z0-9]*)\b([^&]*)&gt;/g, '<span class="tag">&lt;$1$2</span><span class="attr">$3</span><span class="tag">&gt;</span>');
        }
        
        if (language === 'css') {
            return escaped
                .replace(/([a-zA-Z-]+)\s*:/g, '<span class="property">$1</span>:')
                .replace(/(\/\*[\s\S]*?\*\/)/g, '<span class="comment">$1</span>');
        }
        
        return escaped;
    }
}
