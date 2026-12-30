import { PropsWithChildren } from 'react';
import { ActivityIndicator, Pressable, ScrollView, StyleSheet, Text, TextInput, TextInputProps, View, ViewStyle } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { colors, spacing } from '../theme/theme';

type ScreenProps = PropsWithChildren<{
  title?: string;
  subtitle?: string;
  scroll?: boolean;
  edges?: Array<'top' | 'bottom' | 'left' | 'right'>;
}>;

export function Screen({ title, subtitle, children, scroll = true, edges }: ScreenProps) {
  const content = (
    <View style={styles.content}>
      {title ? <Text style={styles.title}>{title}</Text> : null}
      {subtitle ? <Text style={styles.subtitle}>{subtitle}</Text> : null}
      {children}
    </View>
  );

  return (
    <SafeAreaView style={styles.safeArea} edges={edges ?? ['top', 'left', 'right']}>
      {scroll ? <ScrollView keyboardShouldPersistTaps="handled" contentContainerStyle={{ flexGrow: 1 }}>{content}</ScrollView> : content}
    </SafeAreaView>
  );
}

export function Card({ children, style }: PropsWithChildren<{ style?: ViewStyle }>) {
  return <View style={[styles.card, style]}>{children}</View>;
}

export function AppButton({ label, onPress, variant = 'primary', disabled, loading }: {
  label: string;
  onPress: () => void;
  variant?: 'primary' | 'secondary' | 'danger' | 'ghost';
  disabled?: boolean;
  loading?: boolean;
}) {
  return (
    <Pressable
      onPress={onPress}
      disabled={disabled || loading}
      style={({ pressed }) => [
        styles.button,
        styles[`button_${variant}`],
        (disabled || loading) && styles.buttonDisabled,
        pressed && styles.buttonPressed,
      ]}
    >
      {loading ? <ActivityIndicator color={variant === 'secondary' || variant === 'ghost' ? colors.primary : '#fff'} /> : <Text style={[styles.buttonText, (variant === 'secondary' || variant === 'ghost') && styles.buttonTextSecondary]}>{label}</Text>}
    </Pressable>
  );
}

export function Field({ label, error, onPress, editable, ...props }: TextInputProps & { label: string; error?: string }) {
  const input = (
    <TextInput
      placeholderTextColor="#94a3b8"
      style={[styles.input, error && styles.inputError, editable === false && styles.inputReadonly]}
      editable={editable}
      pointerEvents={editable === false && onPress ? 'none' : 'auto'}
      {...props}
    />
  );

  return (
    <View style={styles.fieldWrap}>
      <Text style={styles.label}>{label}</Text>
      {editable === false && onPress ? <Pressable onPress={onPress}>{input}</Pressable> : input}
      {error ? <Text style={styles.error}>{error}</Text> : null}
    </View>
  );
}

export function Row({ children, style }: PropsWithChildren<{ style?: ViewStyle }>) {
  return <View style={[styles.row, style]}>{children}</View>;
}

export function Badge({ label, tone = 'neutral' }: { label: string; tone?: 'neutral' | 'success' | 'warning' | 'danger' }) {
  return <Text style={[styles.badge, styles[`badge_${tone}`]]}>{label}</Text>;
}

export function EmptyState({ title, message }: { title: string; message?: string }) {
  return (
    <Card>
      <Text style={styles.emptyTitle}>{title}</Text>
      {message ? <Text style={styles.emptyText}>{message}</Text> : null}
    </Card>
  );
}

export function LoadingBlock({ label = 'Loading...' }: { label?: string }) {
  return (
    <Card style={styles.loadingBlock}>
      <ActivityIndicator color={colors.primary} />
      <Text style={styles.emptyText}>{label}</Text>
    </Card>
  );
}

export const styles = StyleSheet.create({
  safeArea: { flex: 1, backgroundColor: colors.canvas },
  content: { padding: spacing.lg, gap: spacing.md },
  title: { color: colors.ink, fontSize: 26, fontWeight: '800' },
  subtitle: { color: colors.muted, fontSize: 14, lineHeight: 20 },
  card: { backgroundColor: colors.surface, borderRadius: 8, borderWidth: 1, borderColor: colors.line, padding: spacing.lg, gap: spacing.sm },
  row: { flexDirection: 'row', alignItems: 'center', gap: spacing.sm, flexWrap: 'wrap' },
  button: { minHeight: 46, borderRadius: 8, alignItems: 'center', justifyContent: 'center', paddingHorizontal: spacing.lg, borderWidth: 1 },
  button_primary: { backgroundColor: colors.primary, borderColor: colors.primary },
  button_secondary: { backgroundColor: '#F3F0FA', borderColor: '#C7BBE6' },
  button_danger: { backgroundColor: colors.danger, borderColor: colors.danger },
  button_ghost: { backgroundColor: 'transparent', borderColor: colors.line },
  buttonDisabled: { opacity: 0.55 },
  buttonPressed: { transform: [{ scale: 0.99 }] },
  buttonText: { color: '#fff', fontWeight: '800', fontSize: 15 },
  buttonTextSecondary: { color: colors.primaryDark },
  fieldWrap: { gap: 6 },
  label: { color: colors.ink, fontWeight: '700', fontSize: 13 },
  input: { minHeight: 46, borderWidth: 1, borderColor: colors.line, borderRadius: 8, paddingHorizontal: spacing.md, backgroundColor: '#fff', color: colors.ink, fontSize: 15 },
  inputReadonly: { backgroundColor: '#f8fafc' },
  inputError: { borderColor: colors.danger },
  error: { color: colors.danger, fontSize: 12 },
  badge: { overflow: 'hidden', borderRadius: 999, paddingHorizontal: 10, paddingVertical: 5, fontSize: 12, fontWeight: '800' },
  badge_neutral: { backgroundColor: '#e2e8f0', color: colors.ink },
  badge_success: { backgroundColor: '#dcfce7', color: colors.success },
  badge_warning: { backgroundColor: '#fef3c7', color: colors.warning },
  badge_danger: { backgroundColor: '#fee2e2', color: colors.danger },
  emptyTitle: { color: colors.ink, fontSize: 16, fontWeight: '800' },
  emptyText: { color: colors.muted, fontSize: 13, lineHeight: 19 },
  loadingBlock: { alignItems: 'center' },
});
