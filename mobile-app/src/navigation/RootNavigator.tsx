import { useEffect } from 'react';
import { ActivityIndicator, Text, View } from 'react-native';
import { NavigationContainer } from '@react-navigation/native';
import { createBottomTabNavigator } from '@react-navigation/bottom-tabs';
import { createNativeStackNavigator } from '@react-navigation/native-stack';
import { Feather } from '@expo/vector-icons';
import { useAuthStore } from '../store/authStore';
import { colors } from '../theme/theme';
import { LoginScreen } from '../screens/LoginScreen';
import { DashboardScreen } from '../screens/DashboardScreen';
import { TasksScreen } from '../screens/TasksScreen';
import { ShopsScreen } from '../screens/ShopsScreen';
import { OrdersScreen } from '../screens/OrdersScreen';
import { MoreScreen } from '../screens/MoreScreen';
import { AttendanceScreen } from '../screens/AttendanceScreen';
import { ExpensesScreen } from '../screens/ExpensesScreen';
import { PaymentsScreen } from '../screens/PaymentsScreen';
import { ProductsScreen } from '../screens/ProductsScreen';
import { ScannerScreen } from '../screens/ScannerScreen';
import { ProductDemoScreen } from '../screens/ProductDemoScreen';
import { OrderDetailScreen } from '../screens/OrderDetailScreen';
import { FieldOfficerMapScreen } from '../screens/FieldOfficerMapScreen';
import { UsersScreen } from '../screens/UsersScreen';
import { RolesScreen } from '../screens/RolesScreen';

export type RootStackParamList = {
  Login: undefined;
  Main: { screen?: string; params?: { editOrderId?: number } } | undefined;
  Attendance: undefined;
  Expenses: undefined;
  Payments: undefined;
  Products: undefined;
  Scanner: undefined;
  ProductDemo: undefined;
  OrderDetail: { orderId: number };
  FieldOfficerMap: undefined;
  Users: undefined;
  Roles: undefined;
};

const Stack = createNativeStackNavigator<RootStackParamList>();
const Tab = createBottomTabNavigator();

function SplashScreen() {
  return (
    <View style={{ flex: 1, alignItems: 'center', justifyContent: 'center', backgroundColor: colors.canvas, gap: 10 }}>
      <ActivityIndicator color={colors.primary} />
      <Text style={{ color: colors.muted }}>Preparing Chemnox...</Text>
    </View>
  );
}

function MainTabs() {
  return (
    <Tab.Navigator
      screenOptions={({ route }) => ({
        headerShown: false,
        tabBarActiveTintColor: colors.primary,
        tabBarInactiveTintColor: colors.muted,
        tabBarStyle: { borderTopColor: colors.line, height: 62, paddingTop: 6, paddingBottom: 8 },
        tabBarIcon: ({ color, size }) => {
          const icons: Record<string, keyof typeof Feather.glyphMap> = {
            Home: 'home',
            Tasks: 'check-square',
            Shops: 'map-pin',
            Orders: 'shopping-bag',
            More: 'grid',
          };
          return <Feather name={icons[route.name] ?? 'circle'} color={color} size={size} />;
        },
      })}
    >
      <Tab.Screen name="Home" component={DashboardScreen} />
      <Tab.Screen name="Tasks" component={TasksScreen} />
      <Tab.Screen name="Shops" component={ShopsScreen} />
      <Tab.Screen name="Orders" component={OrdersScreen} />
      <Tab.Screen name="More" component={MoreScreen} />
    </Tab.Navigator>
  );
}

export function RootNavigator() {
  const { token, hydrated, hydrate } = useAuthStore();

  useEffect(() => {
    hydrate();
  }, [hydrate]);

  if (!hydrated) {
    return <SplashScreen />;
  }

  return (
    <NavigationContainer>
      <Stack.Navigator screenOptions={{ headerStyle: { backgroundColor: colors.surface }, headerTintColor: colors.ink }}>
        {token ? (
          <>
            <Stack.Screen name="Main" component={MainTabs} options={{ headerShown: false }} />
            <Stack.Screen name="Attendance" component={AttendanceScreen} />
            <Stack.Screen name="Expenses" component={ExpensesScreen} />
            <Stack.Screen name="Payments" component={PaymentsScreen} />
            <Stack.Screen name="Products" component={ProductsScreen} />
            <Stack.Screen name="Scanner" component={ScannerScreen} options={{ title: 'Scan GTIN' }} />
            <Stack.Screen name="ProductDemo" component={ProductDemoScreen} options={{ title: 'Product Demo' }} />
            <Stack.Screen name="OrderDetail" component={OrderDetailScreen} options={{ title: 'Order Detail' }} />
            <Stack.Screen name="FieldOfficerMap" component={FieldOfficerMapScreen} options={{ title: 'Field Officers' }} />
            <Stack.Screen name="Users" component={UsersScreen} options={{ title: 'Team Directory' }} />
            <Stack.Screen name="Roles" component={RolesScreen} options={{ title: 'Roles & Permissions' }} />
          </>
        ) : (
          <Stack.Screen name="Login" component={LoginScreen} options={{ headerShown: false }} />
        )}
      </Stack.Navigator>
    </NavigationContainer>
  );
}
