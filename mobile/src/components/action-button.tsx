import { Pressable, Text, type PressableProps } from 'react-native';
import { Icon } from '@/components/icon';
import colors from '@/theme/colors.json';

type ActionProps = PressableProps & {
    label: string;
    variant?: 'primary' | 'outline';
    arrow?: boolean;
};

export function ActionButton({
    label,
    variant = 'primary',
    arrow,
    disabled,
    ...props
}: ActionProps) {
    const primary = variant === 'primary';

    return (
        <Pressable
            accessibilityRole="button"
            accessibilityState={{ disabled: Boolean(disabled) }}
            disabled={disabled}
            className={
                'focus:border-orange min-h-14 flex-row items-center justify-center gap-3 rounded border px-5 active:opacity-75 ' +
                (primary
                    ? 'border-orange bg-orange'
                    : 'border-line bg-canvas') +
                (disabled ? ' opacity-60' : '')
            }
            {...props}
        >
            <Text
                className={
                    'text-base font-bold ' +
                    (primary ? 'text-canvas' : 'text-ink')
                }
            >
                {label}
            </Text>
            {arrow && (
                <Icon
                    name="arrow"
                    size={19}
                    color={primary ? colors.canvas : colors.ink}
                />
            )}
        </Pressable>
    );
}
