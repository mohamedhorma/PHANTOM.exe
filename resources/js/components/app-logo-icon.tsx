import { SVGAttributes } from 'react';

/** Neutral default mark (a compass), shown until a logo is set in the identity settings. */
export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg {...props} viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
            <path fillRule="evenodd" d="M12 1.5a10.5 10.5 0 1 1 0 21 10.5 10.5 0 0 1 0-21Zm0 2.1a8.4 8.4 0 1 0 0 16.8 8.4 8.4 0 0 0 0-16.8Z" />
            <path d="M12 5.2 14.5 12h-5L12 5.2Z" />
            <path d="M12 18.8 9.5 12h5L12 18.8Z" opacity=".5" />
        </svg>
    );
}
