// Import the shared page metadata component.
import Head from 'next/head';
// Import the client-side navigation component.
import Link from 'next/link';
// Import the image component for the artwork thumbnails.
import Image from 'next/image';
// Import the shared site layout and its title.
import Layout, { siteTitle } from '../components/layout';
// Import the data function that reads the WordPress custom REST API endpoint.
import { getSortedList } from '../lib/data';
// Import reusable typography styles.
import utilStyles from '../styles/utils.module.css';
// Import page-specific homepage styles.
import styles from '../styles/Home.module.css';

// Run at build time: fetch the sorted artwork list from WordPress via GOT.
export async function getStaticProps() {
  const allData = await getSortedList();
  return {
    props: {
      allData,
    },
  };
}

// Render the homepage content.
export default function Home({ allData }) {
  return (
    <Layout home>
      <Head>
        <title>{siteTitle}</title>
      </Head>
      <section className={`${utilStyles.headingMd} ${styles.intro}`}>
        <p>
          The artworks below are an "Artwork" custom post type with custom
          fields, delivered as JSON by a{' '}
          <a href="https://dev-full-stack-project-awesome.pantheonsite.io/wp-json/twentytwentyfive-child/v1/artworks">
            custom REST API endpoint
          </a>{' '}
          that runs a custom SQL query in my WordPress child theme.
        </p>
      </section>
      <section className={`${utilStyles.headingMd} ${utilStyles.padding1px}`}>
        <h2 className={utilStyles.headingLg}>Artworks</h2>
        <ul className={utilStyles.list}>
          {allData.map(({ id, name, artist, year, image }) => (
            <li className={`${utilStyles.listItem} ${styles.artItem}`} key={id}>
              {image && (
                <Link href={`/${id}`} className={styles.thumb} tabIndex={-1} aria-hidden="true">
                  <Image src={image} alt="" fill sizes="72px" unoptimized />
                </Link>
              )}
              <span>
                <Link href={`/${id}`}>{name}</Link>
                <br />
                <small className={utilStyles.lightText}>
                  {artist} · {year}
                </small>
              </span>
            </li>
          ))}
        </ul>
      </section>
    </Layout>
  );
}
