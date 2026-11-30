// lib/data.js
// Retrieves artwork data from a custom WordPress REST API endpoint using the
// Node GOT module. The endpoint is registered in my Twenty Twenty-Five child
// theme's functions.php and runs a custom SQL query ($wpdb) that JOINs
// wp_posts with wp_postmeta to return the "artwork" custom post type together
// with its Secure Custom Fields (artist, year_created, medium, museum, description).

import got from 'got';

const dataURL =
  'https://dev-full-stack-project-awesome.pantheonsite.io/wp-json/twentytwentyfive-child/v1/artworks';

// Fetch the JSON array of artworks from WordPress.
async function fetchArtworks() {
  const jsonString = await got(dataURL);
  return JSON.parse(jsonString.body);
}

// Used by getStaticPaths in pages/[id].js
export async function getAllIds() {
  const jsonObj = await fetchArtworks();
  return jsonObj.map((item) => {
    return {
      params: {
        id: item.ID.toString(),
      },
    };
  });
}

// Used by getStaticProps in pages/index.js (sorted oldest artwork first)
export async function getSortedList() {
  const jsonObj = await fetchArtworks();

  jsonObj.sort(function (a, b) {
    return Number(a.year_created) - Number(b.year_created);
  });

  return jsonObj.map((item) => {
    return {
      id: item.ID.toString(),
      name: item.post_title,
      artist: item.artist,
      year: item.year_created,
      image: item.image_url || null,
    };
  });
}

// Used by getStaticProps in pages/[id].js
export async function getData(idRequested) {
  const jsonObj = await fetchArtworks();

  const objMatch = jsonObj.filter((obj) => {
    return obj.ID.toString() === idRequested;
  });

  let objReturned;
  if (objMatch.length > 0) {
    objReturned = objMatch[0];
  } else {
    objReturned = {};
  }

  return objReturned;
}
