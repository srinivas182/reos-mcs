// Fixtures for `semgrep --test .semgrep`.
export function Page({ html, url }: { html: string; url: string }) {
    // ruleid: reos.ts.inner-html-or-eval
    document.body.innerHTML = html;
    return (
        <div>
            {/* ruleid: reos.ts.dangerously-set-inner-html */}
            <div className="x" dangerouslySetInnerHTML={{ __html: html }} />
            {/* ruleid: reos.ts.target-blank-without-noopener */}
            <a href={url} target="_blank">Open</a>
            {/* ok: reos.ts.target-blank-without-noopener */}
            <a href={url} target="_blank" rel="noopener noreferrer">Open</a>
        </div>
    );
}
