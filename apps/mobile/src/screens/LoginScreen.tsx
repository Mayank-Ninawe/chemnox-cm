import { useState } from 'react';
import { Image, KeyboardAvoidingView, Platform, ScrollView, StatusBar, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { AppButton, Card, Field } from '../components/ui';
import { useAuthStore } from '../store/authStore';
import { colors, spacing } from '../theme/theme';

export function LoginScreen() {
  const signIn = useAuthStore((state) => state.signIn);
  const storedBaseUrl = useAuthStore((state) => state.apiBaseUrl);
  const [apiBaseUrl, setApiBaseUrl] = useState(storedBaseUrl);
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);

  async function submit() {
    setLoading(true);
    setError(null);
    try {
      await signIn({ email, password, apiBaseUrl });
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Login failed');
    } finally {
      setLoading(false);
    }
  }

  return (
    <SafeAreaView style={{ flex: 1, backgroundColor: colors.canvas }} edges={['top', 'left', 'right']}>
      <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : 'height'} style={{ flex: 1 }}>
        <ScrollView
          keyboardShouldPersistTaps="handled"
          contentContainerStyle={{ flexGrow: 1, justifyContent: 'center', padding: spacing.lg }}
        >
          <View style={{ gap: 16 }}>
            <View style={{ paddingTop: spacing.sm }}>
              <Image source={require('../../assets/chemnox-logo.png')} style={{ width: 220, height: 92, alignSelf: 'center' }} resizeMode="contain" />
              <Text style={{ color: colors.muted, marginTop: 6 }}>Sales and field force automation</Text>
            </View>
            <Card>
              <Field label="API Base URL" autoCapitalize="none" value={apiBaseUrl} onChangeText={setApiBaseUrl} placeholder="https://chemnox.in" />
              <Field label="Email" autoCapitalize="none" keyboardType="email-address" value={email} onChangeText={setEmail} placeholder="employee@chemnox.in" />
              <Field label="Password" secureTextEntry value={password} onChangeText={setPassword} placeholder="Password" />
              {error ? <Text style={{ color: colors.danger, marginBottom: 4 }}>{error}</Text> : null}
              <AppButton label="Sign in" onPress={submit} loading={loading} disabled={!email || !password || !apiBaseUrl} />
            </Card>
          </View>
        </ScrollView>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}
