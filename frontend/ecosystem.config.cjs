module.exports = {
	apps: [
		{
			name: 'mws',
			port: '3000',
			exec_mode: 'cluster',
			max_memory_restart: process.env.PM2_MAX_MEMORY || '1G',
			instances: Number(process.env.PM2_INSTANCES) || 32,
			script: './.output/server/index.mjs'
		}
	]
};
