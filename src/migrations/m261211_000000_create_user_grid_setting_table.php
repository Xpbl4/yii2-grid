<?php

use yii\db\Migration;

/**
 * Creates the table of the grid column settings per user (`xpbl4\grid\models\GridSetting`).
 *
 * ```
 * yii migrate --migrationPath=@xpbl4/grid/migrations
 * ```
 *
 * Without this table the settings are kept in a browser cookie.
 */
class m261211_000000_create_user_grid_setting_table extends Migration
{
	/**
	 * {@inheritdoc}
	 */
	public function safeUp()
	{
		$this->createTable('{{%user_grid_setting}}', [
			'id' => $this->primaryKey(),
			'user_id' => $this->integer()->notNull(),
			'grid' => $this->string(128)->notNull(),
			'settings' => $this->text()->notNull(),
			'updated_at' => $this->integer(),
		]);
		$this->createIndex('idx-user_grid_setting-user_id-grid', '{{%user_grid_setting}}', ['user_id', 'grid'], true);
	}

	/**
	 * {@inheritdoc}
	 */
	public function safeDown()
	{
		$this->dropTable('{{%user_grid_setting}}');
	}
}
