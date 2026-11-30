import Head from 'next/head';
import Layout from '../components/layout';
import { getAllIds, getData } from '../lib/data';
import utilStyles from '../styles/utils.module.css';

// Run at build time: fetch one artwork's custom fields from WordPress via GOT.
export async function getStaticProps({ params }) {
  const itemData = await getData(params.id);
  return {
    props: {
      itemData,
    },
  };
}

// Run at build time: one page per artwork ID returned by the endpoint.
export async function getStaticPaths() {
  const paths = await getAllIds();
  return {
    paths,
    fallback: false,
  };
}

export default function Entry({ itemData }) {
  return (
    <Layout>
      <Head>
        <title>{itemData.post_title}</title>
      </Head>
      <article>
        <h2 className={utilStyles.headingXl}>{itemData.post_title}</h2>
        <p className={utilStyles.lightText}>
          {itemData.artist}, {itemData.year_created}
        </p>
        <ul>
          <li><strong>Artist:</strong> {itemData.artist}</li>
          <li><strong>Year created:</strong> {itemData.year_created}</li>
          <li><strong>Medium:</strong> {itemData.medium}</li>
          <li><strong>Museum:</strong> {itemData.museum}</li>
        </ul>
        <p>{itemData.description}</p>
      </article>
    </Layout>
  );
}
