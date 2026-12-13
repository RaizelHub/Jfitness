import { useState } from 'react';
import {
    Pressable,
    Text,
    TextInput,
    View,
    type TextInputProps,
} from 'react-native';
import { Icon } from '@/components/icon';
import colors from '@/theme/colors.json';

type FieldProps = TextInputProps & { label: string; password?: boolean };

export function FormField({ label, password, ...props }: FieldProps) {
    const [revealed, setRevealed] = useState(false);

    return (
        <View className="gap-2">
            <Text className="text-ink text-sm font-semibold">{label}</Text>
            <View className="border-field bg-surface flex-row items-center rounded border">
                <TextInput
                    accessibilityLabel={label}
                    className="text-ink min-h-14 flex-1 px-4 text-base"
                    placeholderTextColor={colors.muted}
                    selectionColor={colors.orange}
                    secureTextEntry={Boolean(password && !revealed)}
                    {...props}
                />
                {password && (
                    <Pressable
                        accessibilityRole="button"
                        accessibilityLabel={
                            revealed
                                ? `Hide ${label.toLowerCase()}`
                                : `Show ${label.toLowerCase()}`
                        }
                        className="h-14 w-12 items-center justify-center active:opacity-70"
                        onPress={() => setRevealed(!revealed)}
                    >
                        <Icon
                            name={revealed ? 'eyeOff' : 'eye'}
                            size={19}
                            color={colors.muted}
                        />
                    </Pressable>
                )}
            </View>
        </View>
    );
}
