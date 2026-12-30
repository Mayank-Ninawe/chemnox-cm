import { useMemo } from 'react';
import { Text } from 'react-native';
import { useNavigation } from '@react-navigation/native';
import { Feather } from '@expo/vector-icons';
import { AppButton, Card, Row, Screen } from '../components/ui';
import { colors } from '../theme/theme';
import { useAuthStore } from '../store/authStore';

export function MoreScreen() {
  const navigation = useNavigation<any>();
  const user = useAuthStore((s) => s.user);

  const isAdmin = useMemo(() => {
    if (!user?.permissions) return false;
    return (
      user.permissions.includes('all') ||
      user.permissions.includes('settings.roles') ||
      user.permissions.includes('settings.roles.create') ||
      user.permissions.includes('settings.roles.edit')
    );
  }, [user]);

  const items = useMemo(() => {
    const list = [
      { label: 'Attendance', route: 'Attendance', icon: 'clock' },
      { label: 'Expenses', route: 'Expenses', icon: 'credit-card' },
      { label: 'Payments', route: 'Payments', icon: 'dollar-sign' },
      { label: 'Products', route: 'Products', icon: 'package' },
      { label: 'GTIN Scan', route: 'Scanner', icon: 'maximize' },
      { label: 'Product Demo', route: 'ProductDemo', icon: 'target' },
      { label: 'Field Officer Map', route: 'FieldOfficerMap', icon: 'map-pin' },
      { label: 'Team Directory', route: 'Users', icon: 'users' },
    ];

    if (isAdmin) {
      list.push({ label: 'Roles & Permissions', route: 'Roles', icon: 'shield' });
    }

    return list;
  }, [isAdmin]);

  return (
    <Screen title="More" subtitle="Additional field-force tools.">
      {items.map((item) => (
        <Card key={item.route}>
          <Row>
            <Feather name={item.icon as keyof typeof Feather.glyphMap} size={22} color={colors.primary} />
            <Text style={{ color: colors.ink, fontSize: 16, fontWeight: '900', flex: 1 }}>{item.label}</Text>
            <AppButton label="Open" onPress={() => navigation.navigate(item.route)} variant="ghost" />
          </Row>
        </Card>
      ))}
    </Screen>
  );
}
