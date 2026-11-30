import { useLocalSearchParams } from 'expo-router';

import { JoinScreen } from '@/features/moves/JoinScreen';

/**
 * An invite link opened in the app (C21.6, ADR 0110): who invites you and,
 * for an agent elsewhere, what moves with you, then join. The same screen
 * as Me › Join another brokerage, without typing the code.
 */
export default function InviteLinkScreen() {
  const { token } = useLocalSearchParams<{ token: string }>();

  return <JoinScreen token={token} />;
}
