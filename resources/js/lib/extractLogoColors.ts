export type BrandColors = {
    primary: string;
    secondary: string;
    tertiary: string;
};

export function extractLogoColors(file: File): Promise<BrandColors | null> {
    return new Promise((resolve, reject) => {
        const image = new Image();
        const objectUrl = URL.createObjectURL(file);

        image.onload = () => {
            URL.revokeObjectURL(objectUrl);
            const canvas = document.createElement('canvas');
            const size = 40;
            canvas.width = size;
            canvas.height = size;

            const context = canvas.getContext('2d', {
                willReadFrequently: true,
            });

            if (!context) {
                reject(
                    new Error(
                        'No se pudo analizar la imagen en este navegador.',
                    ),
                );
                return;
            }

            const scale = Math.min(size / image.width, size / image.height);
            const width = Math.max(1, Math.floor(image.width * scale));
            const height = Math.max(1, Math.floor(image.height * scale));
            context.drawImage(
                image,
                Math.floor((size - width) / 2),
                Math.floor((size - height) / 2),
                width,
                height,
            );

            const pixels = context.getImageData(0, 0, size, size).data;
            const buckets = new Map<
                string,
                { red: number; green: number; blue: number; count: number }
            >();

            for (let index = 0; index < pixels.length; index += 4) {
                const red = pixels[index];
                const green = pixels[index + 1];
                const blue = pixels[index + 2];
                const alpha = pixels[index + 3];

                if (
                    alpha < 128 ||
                    (red > 245 && green > 245 && blue > 245) ||
                    (red < 10 && green < 10 && blue < 10)
                ) {
                    continue;
                }

                const key = [red, green, blue]
                    .map((channel) => Math.floor(channel / 32))
                    .join(':');
                const bucket = buckets.get(key) ?? {
                    red: 0,
                    green: 0,
                    blue: 0,
                    count: 0,
                };
                bucket.red += red;
                bucket.green += green;
                bucket.blue += blue;
                bucket.count += 1;
                buckets.set(key, bucket);
            }

            const prominent = [...buckets.values()]
                .sort((left, right) => right.count - left.count)
                .slice(0, 3);

            if (prominent.length < 3) {
                resolve(null);
                return;
            }

            const toHex = (value: number) =>
                Math.round(value).toString(16).padStart(2, '0');
            const colors = prominent.map(
                ({ red, green, blue, count }) =>
                    `#${toHex(red / count)}${toHex(green / count)}${toHex(blue / count)}`,
            );

            resolve({
                primary: colors[0],
                secondary: colors[1],
                tertiary: colors[2],
            });
        };

        image.onerror = () => {
            URL.revokeObjectURL(objectUrl);
            reject(new Error('No se pudo leer la imagen seleccionada.'));
        };

        image.src = objectUrl;
    });
}
