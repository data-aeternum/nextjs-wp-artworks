/** @type {import('next').NextConfig} */
module.exports = {
  images: {
    // WordPress media-library pictures are rendered with `unoptimized` (loaded
    // straight from Pantheon by the browser): Pantheon's edge challenges Vercel's
    // image optimizer when it fetches /wp-content/uploads.
    remotePatterns: [
      {
        protocol: 'https',
        hostname: 'dev-full-stack-project-awesome.pantheonsite.io',
        pathname: '/wp-content/uploads/**',
      },
    ],
  },
};
