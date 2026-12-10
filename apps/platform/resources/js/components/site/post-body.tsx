import type { ReactNode } from 'react';

/**
 * A blog post's text (S22, A22.3): plain text where a blank line starts a
 * new paragraph, "## " starts a heading and "- " starts a list item. No
 * HTML is ever read from the post, so nothing in it can run.
 */
export function PostBody({ text }: { text: string }) {
    const blocks = text
        .split(/\n{2,}/)
        .map((b) => b.trim())
        .filter(Boolean);
    const out: ReactNode[] = [];

    blocks.forEach((block, index) => {
        const lines = block.split('\n');
        if (block.startsWith('## ')) {
            out.push(
                <h2
                    key={index}
                    className="pt-4 font-display text-2xl font-semibold tracking-tight text-foreground md:text-3xl"
                >
                    {block.slice(3)}
                </h2>,
            );
        } else if (lines.every((line) => line.startsWith('- '))) {
            out.push(
                <ul
                    key={index}
                    className="list-disc space-y-2 pl-6 marker:text-reos-site-brass"
                >
                    {lines.map((line, i) => (
                        <li key={i}>{line.slice(2)}</li>
                    ))}
                </ul>,
            );
        } else {
            out.push(<p key={index}>{block}</p>);
        }
    });

    return (
        <div className="space-y-5 text-lg leading-[1.75] text-foreground">
            {out}
        </div>
    );
}
