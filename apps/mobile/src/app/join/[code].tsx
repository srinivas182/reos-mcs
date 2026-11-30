import { Redirect, useLocalSearchParams } from 'expo-router';

/**
 * An invite-and-earn link opened in the app (C21.6): Referrals, with the
 * code filled in to say who invited you (B14.3b).
 */
export default function InviteAndEarnLink() {
  const { code } = useLocalSearchParams<{ code: string }>();

  return <Redirect href={{ pathname: '/referrals', params: { code } }} />;
}
