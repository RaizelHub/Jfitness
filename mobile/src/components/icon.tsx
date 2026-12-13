import Svg, { Path } from 'react-native-svg';

const paths = {
    arrow: 'M4 12h15m-6-6 6 6-6 6',
    back: 'm15 5-7 7 7 7',
    location:
        'M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0ZM15 10a3 3 0 1 0-6 0 3 3 0 0 0 6 0Z',
    eye: 'M2 12s3.6-6 10-6 10 6 10 6-3.6 6-10 6S2 12 2 12Zm13 0a3 3 0 1 0-6 0 3 3 0 0 0 6 0Z',
    eyeOff: 'm3 3 18 18M10 6.2a12.5 12.5 0 0 1 2-.2c6.4 0 10 6 10 6a18 18 0 0 1-3 3.2M6.1 7.6A17.8 17.8 0 0 0 2 12s3.6 6 10 6c1.4 0 2.7-.3 3.8-.7M10 10a3 3 0 0 0 4 4',
    member: 'M20 21H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h16a1 1 0 0 1 1 1v16a1 1 0 0 1-1 1ZM15 9a3 3 0 1 0-6 0 3 3 0 0 0 6 0Zm3 9a6 6 0 0 0-12 0',
};

export function Icon({
    name,
    size,
    color,
}: {
    name: keyof typeof paths;
    size: number;
    color: string;
}) {
    return (
        <Svg accessible={false} width={size} height={size} viewBox="0 0 24 24">
            <Path
                d={paths[name]}
                fill="none"
                stroke={color}
                strokeWidth={1.8}
                strokeLinecap="round"
                strokeLinejoin="round"
            />
        </Svg>
    );
}
