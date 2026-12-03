package index

const upsertProductScript = `
if (ctx._source.deleted == true || (ctx._source.productVersion != null && ctx._source.productVersion > params.version)) {
  ctx.op = 'none';
} else {
  ctx._source.putAll(params.fields);
  ctx._source.productVersion = params.version;
  ctx._source.deleted = false;
  if (ctx._source.inStock == null) {
    ctx._source.inStock = false;
    ctx._source.available = 0;
  }
}
`

const deleteProductScript = `
ctx._source.clear();
ctx._source.id = params.id;
ctx._source.deleted = true;
ctx._source.productVersion = params.version;
`

const updateStockScript = `
if (ctx._source.stockVersion != null && ctx._source.stockVersion > params.version) {
  ctx.op = 'none';
} else {
  ctx._source.id = params.id;
  ctx._source.available = params.available;
  ctx._source.inStock = params.available > 0;
  ctx._source.stockVersion = params.version;
}
`

const versionedUpsertScript = `
if (ctx._source.version != null && ctx._source.version > params.version) {
  ctx.op = 'none';
} else {
  ctx._source.putAll(params.fields);
  ctx._source.version = params.version;
}
`
