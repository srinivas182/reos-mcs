import { JoinScreen } from '@/features/moves/JoinScreen';

/**
 * Join another brokerage or team (A14.3): the invite code, then — for an
 * agent elsewhere — what moves with them, what stays with the old
 * brokerage and what ends, before they confirm. An invite link the app
 * opened (C21.6) skips the code: see app/invite/[token].tsx.
 */
export default function MoveScreen() {
  return <JoinScreen />;
}
