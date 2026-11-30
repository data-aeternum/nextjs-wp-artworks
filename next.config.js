/** @type {import('next').NextConfig} */
module.exports = {
  images: {
    // Allow next/image to load and optimize pictures from the WordPress media library.
    remotePatterns: [
      {
        protocol: 'https',
        hostname: 'dev-full-stack-project-awesome.pantheonsite.io',
        pathname: '/wp-content/uploads/**',
      },
    ],
  },
};
