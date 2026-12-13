import { Image } from 'expo-image';
import logo from '../../assets/brand/logo.webp';

export function BrandLogo({ height = 64 }: { height?: number }) {
    return (
        <Image
            accessibilityLabel="JFitness Gym"
            contentFit="contain"
            source={logo}
            style={{ height, width: (182 / 174) * height }}
        />
    );
}
