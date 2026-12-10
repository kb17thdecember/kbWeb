<template>
    <AdminLayout
        :stats="props.stats"
        :open-requests-count="props.openRequestsCount"
        :chat-unread-count="props.chatUnreadCount"
        :support-projects-count="props.supportProjectsCount"
    >
        <div class="page-head">
            <div>
                <h2>Cài đặt hệ thống &amp; Trình chỉnh sửa trực quan</h2>
                <p>Chọn từng phân khu bên trái để chỉnh sửa gọn gàng và xem trước giao diện thực tế ngay bên phải.</p>
            </div>
            <div class="actions">
                <span class="studio-status-pill" :class="{ 'is-dirty': isFormDirty }">
                    <i></i>
                    {{ isFormDirty ? 'Có thay đổi chưa lưu' : 'Đã đồng bộ' }}
                </span>
                <a
                    :href="activeTab === 'about' ? '/about-us' : '/'"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="btn"
                >
                    <FontAwesomeIcon icon="fa-solid fa-arrow-up-right-from-square" />
                    {{ activeTab === 'about' ? 'Mở trang Về chúng tôi' : 'Mở trang khách hàng' }}
                </a>
                <button class="btn" type="button" :disabled="form.processing" @click="restoreDefaults">
                    <FontAwesomeIcon icon="fa-solid fa-rotate-left" /> Khôi phục tất cả
                </button>
                <button class="btn primary" type="button" :disabled="form.processing" @click="submitSettings">
                    <FontAwesomeIcon :icon="form.processing ? 'fa-solid fa-spinner' : 'fa-solid fa-floppy-disk'" />
                    {{ form.processing ? 'Đang lưu...' : 'Lưu cài đặt' }}
                </button>
            </div>
        </div>

        <!-- TOP PAGE SWITCHER -->
        <nav class="studio-page-tabs" role="tablist" aria-label="Nhóm trang cài đặt">
            <button
                v-for="tab in pageTabs"
                :key="tab.id"
                type="button"
                role="tab"
                class="studio-page-tab"
                :class="{ 'is-active': activeTab === tab.id }"
                :aria-selected="activeTab === tab.id"
                @click="selectPageTab(tab.id)"
            >
                <span class="studio-page-tab-icon">
                    <FontAwesomeIcon :icon="tab.icon" />
                </span>
                <span class="studio-page-tab-copy">
                    <strong>{{ tab.title }}</strong>
                    <small>{{ tab.subtitle }}</small>
                </span>
                <span class="studio-page-tab-count">{{ tab.sectionsCount }} phần</span>
            </button>
        </nav>

        <!-- 3-ZONE VISUAL STUDIO -->
        <form class="studio-workspace" @submit.prevent="submitSettings">
            <!-- ZONE 1: SECTION OUTLINE / NAVIGATOR -->
            <aside class="studio-outline" aria-label="Danh mục các phần chỉnh sửa">
                <div class="studio-outline-head">
                    <span>Cấu trúc trang</span>
                    <small>{{ currentSections.length }} phân khu</small>
                </div>

                <div class="studio-outline-list">
                    <button
                        v-for="(sec, idx) in currentSections"
                        :key="sec.id"
                        type="button"
                        class="studio-outline-item"
                        :class="{ 'is-active': activeSection === sec.id }"
                        @click="activeSection = sec.id"
                    >
                        <span class="studio-outline-num">{{ String(idx + 1).padStart(2, '0') }}</span>
                        <span class="studio-outline-copy">
                            <strong>{{ sec.label }}</strong>
                            <small>{{ sec.meta }}</small>
                        </span>
                    </button>
                </div>

                <div class="studio-outline-tip">
                    <b>Mẹo thao tác nhanh</b>
                    <p>Nhấn trực tiếp vào từng khối trong khung <em>Xem trước trực quan</em> bên phải để nhảy nhanh đến phần cần sửa.</p>
                </div>
            </aside>

            <!-- ZONE 2: FOCUSED SECTION EDITOR -->
            <div class="studio-editor-col">
                <div class="studio-editor-card">
                    <div class="studio-editor-head">
                        <div>
                            <span class="studio-step-kicker">
                                PHẦN {{ String(currentSectionIndex + 1).padStart(2, '0') }} / {{ String(currentSections.length).padStart(2, '0') }}
                            </span>
                            <h3>{{ currentSectionObj.label }}</h3>
                            <p>{{ currentSectionObj.description }}</p>
                        </div>
                        <button
                            type="button"
                            class="mini"
                            title="Khôi phục riêng phần đang mở về mặc định"
                            @click="restoreCurrentSection"
                        >
                            <FontAwesomeIcon icon="fa-solid fa-rotate-left" /> Đặt lại phần này
                        </button>
                    </div>

                    <!-- ==================== HOME SECTIONS ==================== -->
                    <div v-if="activeSection === 'home_hero'" class="formgrid">
                        <div class="field full">
                            <label for="settingHeroKicker">NHÃN KICKER (DÒNG NHỎ TRÊN TIÊU ĐỀ)</label>
                            <input
                                id="settingHeroKicker"
                                v-model="form.home_hero_kicker"
                                type="text"
                                maxlength="80"
                                placeholder="THẾ HỆ MỚI"
                            >
                            <small v-if="form.errors.home_hero_kicker" class="field-error">{{ form.errors.home_hero_kicker }}</small>
                        </div>

                        <div class="field">
                            <label for="settingHeroLine1">TIÊU ĐỀ HERO — DÒNG 1</label>
                            <input
                                id="settingHeroLine1"
                                v-model="form.home_hero_title_line1"
                                type="text"
                                maxlength="120"
                                placeholder="CHUẨN MỰC"
                            >
                            <small v-if="form.errors.home_hero_title_line1" class="field-error">{{ form.errors.home_hero_title_line1 }}</small>
                        </div>

                        <div class="field">
                            <label for="settingHeroLine2">TIÊU ĐỀ HERO — DÒNG 2</label>
                            <input
                                id="settingHeroLine2"
                                v-model="form.home_hero_title_line2"
                                type="text"
                                maxlength="120"
                                placeholder="VẬT TƯ HVAC"
                            >
                            <small v-if="form.errors.home_hero_title_line2" class="field-error">{{ form.errors.home_hero_title_line2 }}</small>
                        </div>

                        <div class="field full">
                            <label for="settingHeroTagline">MÔ TẢ NGẮN DƯỚI TIÊU ĐỀ HERO (XUỐNG DÒNG BẰNG ENTER)</label>
                            <textarea
                                id="settingHeroTagline"
                                v-model="form.home_hero_tagline"
                                rows="3"
                                maxlength="300"
                                placeholder="Giải pháp nhiệt & bảo ôn&#10;chuyển động cùng công trình của bạn."
                            ></textarea>
                            <small v-if="form.errors.home_hero_tagline" class="field-error">{{ form.errors.home_hero_tagline }}</small>
                        </div>
                    </div>

                    <div v-else-if="activeSection === 'home_manifesto'" class="formgrid">
                        <div class="field">
                            <label for="settingManifestoQuote">KHẨU HIỆU MANIFESTO (2 DÒNG — DÒNG 2 IN NGHIÊNG)</label>
                            <textarea
                                id="settingManifestoQuote"
                                v-model="form.home_manifesto_quote"
                                rows="2"
                                maxlength="160"
                                placeholder="Less loss.&#10;More life."
                            ></textarea>
                            <small v-if="form.errors.home_manifesto_quote" class="field-error">{{ form.errors.home_manifesto_quote }}</small>
                        </div>

                        <div class="field">
                            <label for="settingHomeAboutHeading">TIÊU ĐỀ MỤC VỀ CHÚNG TÔI (2 DÒNG)</label>
                            <textarea
                                id="settingHomeAboutHeading"
                                v-model="form.home_about_heading"
                                rows="2"
                                maxlength="200"
                                placeholder="Từ bản vẽ kỹ thuật đến&#10;công trình thực tế."
                            ></textarea>
                            <small v-if="form.errors.home_about_heading" class="field-error">{{ form.errors.home_about_heading }}</small>
                        </div>

                        <div class="field full">
                            <label for="settingManifestoDesc">MÔ TẢ TRONG THẺ MANIFESTO</label>
                            <textarea
                                id="settingManifestoDesc"
                                v-model="form.home_manifesto_desc"
                                rows="3"
                                maxlength="600"
                            ></textarea>
                            <small v-if="form.errors.home_manifesto_desc" class="field-error">{{ form.errors.home_manifesto_desc }}</small>
                        </div>

                        <div class="field full">
                            <label for="settingHomeAboutLead">ĐOẠN GIỚI THIỆU NGẮN MỤC VỀ CHÚNG TÔI (TRANG CHỦ)</label>
                            <textarea
                                id="settingHomeAboutLead"
                                v-model="form.home_about_lead"
                                rows="3"
                                maxlength="800"
                            ></textarea>
                            <small v-if="form.errors.home_about_lead" class="field-error">{{ form.errors.home_about_lead }}</small>
                        </div>
                    </div>

                    <div v-else-if="activeSection === 'home_quote'" class="formgrid">
                        <div class="field full">
                            <label for="settingHomeQuote">CÂU TRÍCH DẪN CAM KẾT (CUỐI MỤC QUY TRÌNH LÀM VIỆC)</label>
                            <textarea
                                id="settingHomeQuote"
                                v-model="form.home_quote_text"
                                rows="4"
                                maxlength="500"
                                placeholder="Nhập câu trích dẫn thể hiện cam kết chất lượng của thương hiệu..."
                            ></textarea>
                            <small v-if="form.errors.home_quote_text" class="field-error">{{ form.errors.home_quote_text }}</small>
                        </div>
                    </div>

                    <!-- ==================== GENERAL SECTIONS ==================== -->
                    <div v-else-if="activeSection === 'general_brand'" class="formgrid">
                        <div class="field full">
                            <label for="settingSiteLogoUrl">LOGO TRANG WEB (ẢNH TẢI LÊN HOẶC ĐƯỜNG DẪN URL)</label>
                            <div class="site-settings-logo-picker">
                                <div class="site-settings-logo-preview crimson-logo-bg">
                                    <img
                                        v-if="previewLogoUrl"
                                        :src="previewLogoUrl"
                                        :alt="form.company_name || 'Logo'"
                                        class="site-settings-logo-img"
                                    >
                                    <span v-else class="crimson-brand-dots" aria-hidden="true">
                                        <i></i><i></i><i></i><i></i>
                                    </span>
                                </div>
                                <div class="site-settings-logo-controls">
                                    <div class="site-settings-logo-actions">
                                        <label class="btn site-settings-upload-btn">
                                            <FontAwesomeIcon icon="fa-solid fa-upload" />
                                            Tải ảnh Logo
                                            <input
                                                ref="logoFileInputRef"
                                                type="file"
                                                accept="image/*"
                                                hidden
                                                @change="onSelectLogoFile"
                                            >
                                        </label>
                                        <button
                                            v-if="previewLogoUrl"
                                            type="button"
                                            class="btn danger"
                                            @click="clearSiteLogo"
                                        >
                                            <FontAwesomeIcon icon="fa-solid fa-trash-can" />
                                            Xóa logo
                                        </button>
                                    </div>
                                    <input
                                        id="settingSiteLogoUrl"
                                        v-model="form.site_logo"
                                        type="text"
                                        maxlength="500"
                                        placeholder="Hoặc dán đường dẫn ảnh logo (VD: /storage/settings/logo.png)"
                                        @input="onManualLogoUrlInput"
                                    >
                                    <small class="site-settings-logo-hint">
                                        Hỗ trợ PNG, SVG, WEBP, JPG (tối đa 5MB). Để trống sẽ dùng biểu tượng lưới 4 ô mặc định.
                                    </small>
                                    <small v-if="form.errors.site_logo || form.errors.site_logo_file" class="field-error">
                                        {{ form.errors.site_logo_file || form.errors.site_logo }}
                                    </small>
                                </div>
                            </div>
                        </div>

                        <div class="field">
                            <label for="settingCompanyName">TÊN THƯƠNG HIỆU *</label>
                            <input
                                id="settingCompanyName"
                                v-model="form.company_name"
                                type="text"
                                maxlength="120"
                                placeholder="HVAC Mart"
                                required
                            >
                            <small v-if="form.errors.company_name" class="field-error">{{ form.errors.company_name }}</small>
                        </div>

                        <div class="field">
                            <label for="settingCompanyTagline">KHẨU HIỆU PHỤ (IN BÁO GIÁ / PDF)</label>
                            <input
                                id="settingCompanyTagline"
                                v-model="form.company_tagline"
                                type="text"
                                maxlength="160"
                                placeholder="HVAC & ENGINEERING SUPPLY"
                            >
                            <small v-if="form.errors.company_tagline" class="field-error">{{ form.errors.company_tagline }}</small>
                        </div>

                        <div class="field full">
                            <label for="settingFooterDesc">MÔ TẢ DOANH NGHIỆP Ở CHÂN TRANG (FOOTER) *</label>
                            <textarea
                                id="settingFooterDesc"
                                v-model="form.footer_description"
                                rows="3"
                                maxlength="500"
                                placeholder="Đầu mối cung ứng thiết bị và vật tư kỹ thuật..."
                                required
                            ></textarea>
                            <small v-if="form.errors.footer_description" class="field-error">{{ form.errors.footer_description }}</small>
                        </div>

                        <div class="field full">
                            <label for="settingCopyright">DÒNG BẢN QUYỀN (COPYRIGHT) *</label>
                            <input
                                id="settingCopyright"
                                v-model="form.copyright_text"
                                type="text"
                                maxlength="255"
                                placeholder="© 2026 HVAC Mart. Bảo lưu mọi quyền."
                                required
                            >
                            <small v-if="form.errors.copyright_text" class="field-error">{{ form.errors.copyright_text }}</small>
                        </div>
                    </div>

                    <div v-else-if="activeSection === 'general_contact'" class="formgrid">
                        <div class="field">
                            <label for="settingHotline">HOTLINE HIỂN THỊ *</label>
                            <input
                                id="settingHotline"
                                v-model="form.hotline"
                                type="text"
                                maxlength="50"
                                placeholder="0979.807.234"
                                required
                            >
                            <small v-if="form.errors.hotline" class="field-error">{{ form.errors.hotline }}</small>
                        </div>

                        <div class="field">
                            <label for="settingZaloPhone">SỐ ĐIỆN THOẠI ZALO / GỌI NHANH *</label>
                            <input
                                id="settingZaloPhone"
                                v-model="form.zalo_phone"
                                type="text"
                                maxlength="50"
                                placeholder="0979807234"
                                required
                            >
                            <small v-if="form.errors.zalo_phone" class="field-error">{{ form.errors.zalo_phone }}</small>
                        </div>

                        <div class="field">
                            <label for="settingEmail">EMAIL NHẬN BÁO GIÁ &amp; LIÊN HỆ *</label>
                            <input
                                id="settingEmail"
                                v-model="form.contact_email"
                                type="email"
                                maxlength="255"
                                placeholder="kbnguyen0311@gmail.com"
                                required
                            >
                            <small v-if="form.errors.contact_email" class="field-error">{{ form.errors.contact_email }}</small>
                        </div>

                        <div class="field">
                            <label for="settingWorkingHours">GIỜ LÀM VIỆC *</label>
                            <input
                                id="settingWorkingHours"
                                v-model="form.working_hours"
                                type="text"
                                maxlength="160"
                                placeholder="Thứ 2 – Thứ 7 · 08:00–17:30"
                                required
                            >
                            <small v-if="form.errors.working_hours" class="field-error">{{ form.errors.working_hours }}</small>
                        </div>

                        <div class="field full">
                            <label for="settingAddress">ĐỊA CHỈ VĂN PHÒNG / SHOWROOM *</label>
                            <input
                                id="settingAddress"
                                v-model="form.address"
                                type="text"
                                maxlength="255"
                                placeholder="Hà Nội, Việt Nam"
                                required
                            >
                            <small v-if="form.errors.address" class="field-error">{{ form.errors.address }}</small>
                        </div>
                    </div>

                    <div v-else-if="activeSection === 'general_social'" class="formgrid">
                        <div class="field full">
                            <label for="settingFacebookUrl">LIÊN KẾT FACEBOOK *</label>
                            <input
                                id="settingFacebookUrl"
                                v-model="form.facebook_url"
                                type="text"
                                maxlength="255"
                                placeholder="https://facebook.com/..."
                                required
                            >
                            <small v-if="form.errors.facebook_url" class="field-error">{{ form.errors.facebook_url }}</small>
                        </div>

                        <div class="field full">
                            <label for="settingLinkedinUrl">LIÊN KẾT LINKEDIN *</label>
                            <input
                                id="settingLinkedinUrl"
                                v-model="form.linkedin_url"
                                type="text"
                                maxlength="255"
                                placeholder="https://linkedin.com/..."
                                required
                            >
                            <small v-if="form.errors.linkedin_url" class="field-error">{{ form.errors.linkedin_url }}</small>
                        </div>

                        <div class="field full">
                            <label for="settingZaloUrl">LIÊN KẾT CHAT ZALO TRỰC TIẾP *</label>
                            <input
                                id="settingZaloUrl"
                                v-model="form.zalo_url"
                                type="text"
                                maxlength="255"
                                placeholder="https://zalo.me/0979807234"
                                required
                            >
                            <small v-if="form.errors.zalo_url" class="field-error">{{ form.errors.zalo_url }}</small>
                        </div>
                    </div>

                    <!-- ==================== ABOUT SECTIONS ==================== -->
                    <div v-else-if="activeSection === 'about_intro'" class="formgrid">
                        <div class="field">
                            <label for="settingAboutEyebrow">NHÃN ĐẦU TRANG (EYEBROW)</label>
                            <input
                                id="settingAboutEyebrow"
                                v-model="form.about_intro_eyebrow"
                                type="text"
                                maxlength="120"
                                placeholder="HVAC MART / HỒ SƠ NĂNG LỰC & ĐỊNH HƯỚNG"
                            >
                            <small v-if="form.errors.about_intro_eyebrow" class="field-error">{{ form.errors.about_intro_eyebrow }}</small>
                        </div>

                        <div class="field">
                            <label for="settingAboutTitle">TIÊU ĐỀ CHÍNH</label>
                            <input
                                id="settingAboutTitle"
                                v-model="form.about_intro_title"
                                type="text"
                                maxlength="160"
                                placeholder="Về chúng tôi"
                            >
                            <small v-if="form.errors.about_intro_title" class="field-error">{{ form.errors.about_intro_title }}</small>
                        </div>

                        <div class="field full">
                            <label for="settingAboutIntroDesc">MÔ TẢ MỞ ĐẦU TRANG</label>
                            <textarea
                                id="settingAboutIntroDesc"
                                v-model="form.about_intro_description"
                                rows="2"
                                maxlength="800"
                            ></textarea>
                            <small v-if="form.errors.about_intro_description" class="field-error">{{ form.errors.about_intro_description }}</small>
                        </div>

                        <div class="field full">
                            <label for="settingAboutStoryTitle">TIÊU ĐỀ HỒ SƠ DOANH NGHIỆP</label>
                            <input
                                id="settingAboutStoryTitle"
                                v-model="form.about_story_title"
                                type="text"
                                maxlength="220"
                            >
                            <small v-if="form.errors.about_story_title" class="field-error">{{ form.errors.about_story_title }}</small>
                        </div>

                        <div class="field full">
                            <label for="settingAboutStoryP1">ĐOẠN GIỚI THIỆU 1</label>
                            <textarea
                                id="settingAboutStoryP1"
                                v-model="form.about_story_paragraph_1"
                                rows="3"
                                maxlength="1500"
                            ></textarea>
                            <small v-if="form.errors.about_story_paragraph_1" class="field-error">{{ form.errors.about_story_paragraph_1 }}</small>
                        </div>

                        <div class="field full">
                            <label for="settingAboutStoryP2">ĐOẠN GIỚI THIỆU 2</label>
                            <textarea
                                id="settingAboutStoryP2"
                                v-model="form.about_story_paragraph_2"
                                rows="3"
                                maxlength="1500"
                            ></textarea>
                            <small v-if="form.errors.about_story_paragraph_2" class="field-error">{{ form.errors.about_story_paragraph_2 }}</small>
                        </div>

                        <div class="field">
                            <label for="settingAboutDossierTitle">TIÊU ĐỀ KHỐI NĂNG LỰC THỰC THI</label>
                            <input
                                id="settingAboutDossierTitle"
                                v-model="form.about_dossier_title"
                                type="text"
                                maxlength="160"
                            >
                        </div>

                        <div class="field">
                            <label for="settingAboutDossierDesc">MÔ TẢ KHỐI NĂNG LỰC THỰC THI</label>
                            <input
                                id="settingAboutDossierDesc"
                                v-model="form.about_dossier_description"
                                type="text"
                                maxlength="600"
                            >
                        </div>
                    </div>

                    <div v-else-if="activeSection === 'about_philosophy'" class="studio-subtab-section">
                        <div class="subtab-pills" role="tablist">
                            <button
                                type="button"
                                class="subtab-pill"
                                :class="{ 'is-active': activePhilosophyTab === 'vision' }"
                                @click="activePhilosophyTab = 'vision'"
                            >
                                01. Tầm nhìn
                            </button>
                            <button
                                type="button"
                                class="subtab-pill"
                                :class="{ 'is-active': activePhilosophyTab === 'mission' }"
                                @click="activePhilosophyTab = 'mission'"
                            >
                                02. Sứ mệnh
                            </button>
                            <button
                                type="button"
                                class="subtab-pill"
                                :class="{ 'is-active': activePhilosophyTab === 'values' }"
                                @click="activePhilosophyTab = 'values'"
                            >
                                03. Giá trị cốt lõi
                            </button>
                        </div>

                        <div v-if="activePhilosophyTab === 'vision'" class="formgrid">
                            <div class="field full">
                                <label for="settingVisionTitle">TIÊU ĐỀ TẦM NHÌN</label>
                                <input id="settingVisionTitle" v-model="form.about_vision_title" type="text" maxlength="250">
                            </div>
                            <div class="field full">
                                <label for="settingVisionSummary">TÓM TẮT TẦM NHÌN</label>
                                <textarea id="settingVisionSummary" v-model="form.about_vision_summary" rows="3" maxlength="1000"></textarea>
                            </div>
                            <div class="field full">
                                <label for="settingVisionPoints">CÁC ĐIỂM NỔI BẬT (MỖI DÒNG 1 Ý)</label>
                                <textarea id="settingVisionPoints" v-model="form.about_vision_points" rows="4" maxlength="2000"></textarea>
                            </div>
                        </div>

                        <div v-else-if="activePhilosophyTab === 'mission'" class="formgrid">
                            <div class="field full">
                                <label for="settingMissionTitle">TIÊU ĐỀ SỨ MỆNH</label>
                                <input id="settingMissionTitle" v-model="form.about_mission_title" type="text" maxlength="250">
                            </div>
                            <div class="field full">
                                <label for="settingMissionSummary">TÓM TẮT SỨ MỆNH</label>
                                <textarea id="settingMissionSummary" v-model="form.about_mission_summary" rows="3" maxlength="1000"></textarea>
                            </div>
                            <div class="field full">
                                <label for="settingMissionPoints">CÁC ĐIỂM NỔI BẬT (MỖI DÒNG 1 Ý)</label>
                                <textarea id="settingMissionPoints" v-model="form.about_mission_points" rows="4" maxlength="2000"></textarea>
                            </div>
                        </div>

                        <div v-else class="formgrid">
                            <div class="field full">
                                <label for="settingValuesTitle">TIÊU ĐỀ GIÁ TRỊ CỐT LÕI</label>
                                <input id="settingValuesTitle" v-model="form.about_values_title" type="text" maxlength="250">
                            </div>
                            <div class="field full">
                                <label for="settingValuesSummary">TÓM TẮT GIÁ TRỊ CỐT LÕI</label>
                                <textarea id="settingValuesSummary" v-model="form.about_values_summary" rows="3" maxlength="1000"></textarea>
                            </div>
                            <div class="field full">
                                <label for="settingValuesPoints">CÁC ĐIỂM NỔI BẬT (MỖI DÒNG 1 Ý)</label>
                                <textarea id="settingValuesPoints" v-model="form.about_values_points" rows="4" maxlength="2000"></textarea>
                            </div>
                        </div>
                    </div>

                    <div v-else-if="activeSection === 'about_milestones'" class="studio-repeater-wrap">
                        <div class="studio-repeater-toolbar">
                            <span>Hiện có <b>{{ form.about_milestones_list.length }}</b> giai đoạn (tối đa 10)</span>
                            <button
                                type="button"
                                class="btn"
                                :disabled="form.about_milestones_list.length >= 10"
                                @click="addMilestone"
                            >
                                + Thêm giai đoạn
                            </button>
                        </div>

                        <div class="repeater-list">
                            <article
                                v-for="(item, idx) in form.about_milestones_list"
                                :key="`milestone-${idx}`"
                                class="repeater-item"
                            >
                                <div class="repeater-item-head">
                                    <strong>Mốc #{{ String(idx + 1).padStart(2, '0') }}</strong>
                                    <button
                                        v-if="form.about_milestones_list.length > 1"
                                        type="button"
                                        class="mini danger"
                                        @click="removeMilestone(idx)"
                                    >
                                        <FontAwesomeIcon icon="fa-solid fa-trash-can" /> Xóa
                                    </button>
                                </div>
                                <div class="formgrid">
                                    <div class="field">
                                        <label :for="`milestoneStep${idx}`">NHÃN GIAI ĐOẠN</label>
                                        <input
                                            :id="`milestoneStep${idx}`"
                                            v-model="item.step"
                                            type="text"
                                            maxlength="60"
                                            placeholder="GIAI ĐOẠN 01"
                                        >
                                    </div>
                                    <div class="field">
                                        <label :for="`milestoneTitle${idx}`">TIÊU ĐỀ GIAI ĐOẠN</label>
                                        <input
                                            :id="`milestoneTitle${idx}`"
                                            v-model="item.title"
                                            type="text"
                                            maxlength="200"
                                            placeholder="Tên cột mốc phát triển"
                                        >
                                    </div>
                                    <div class="field full">
                                        <label :for="`milestoneDesc${idx}`">MÔ TẢ CHI TIẾT</label>
                                        <textarea
                                            :id="`milestoneDesc${idx}`"
                                            v-model="item.desc"
                                            rows="2"
                                            maxlength="1000"
                                        ></textarea>
                                    </div>
                                </div>
                            </article>
                        </div>
                    </div>

                    <div v-else-if="activeSection === 'about_faqs'" class="studio-repeater-wrap">
                        <div class="studio-repeater-toolbar">
                            <span>Hiện có <b>{{ form.about_faqs_list.length }}</b> câu hỏi (tối đa 15)</span>
                            <button
                                type="button"
                                class="btn"
                                :disabled="form.about_faqs_list.length >= 15"
                                @click="addFaq"
                            >
                                + Thêm câu hỏi
                            </button>
                        </div>

                        <div class="repeater-list">
                            <article
                                v-for="(faq, idx) in form.about_faqs_list"
                                :key="`faq-${idx}`"
                                class="repeater-item"
                            >
                                <div class="repeater-item-head">
                                    <strong>Câu hỏi #{{ String(idx + 1).padStart(2, '0') }}</strong>
                                    <button
                                        v-if="form.about_faqs_list.length > 1"
                                        type="button"
                                        class="mini danger"
                                        @click="removeFaq(idx)"
                                    >
                                        <FontAwesomeIcon icon="fa-solid fa-trash-can" /> Xóa
                                    </button>
                                </div>
                                <div class="formgrid">
                                    <div class="field full">
                                        <label :for="`faqQuestion${idx}`">CÂU HỎI</label>
                                        <input
                                            :id="`faqQuestion${idx}`"
                                            v-model="faq.question"
                                            type="text"
                                            maxlength="300"
                                            placeholder="Nhập câu hỏi thường gặp..."
                                        >
                                    </div>
                                    <div class="field full">
                                        <label :for="`faqAnswer${idx}`">CÂU TRẢ LỜI</label>
                                        <textarea
                                            :id="`faqAnswer${idx}`"
                                            v-model="faq.answer"
                                            rows="3"
                                            maxlength="2000"
                                            placeholder="Nhập nội dung giải đáp chi tiết..."
                                        ></textarea>
                                    </div>
                                </div>
                            </article>
                        </div>
                    </div>

                    <div v-else-if="activeSection === 'about_cta'" class="formgrid">
                        <div class="field full">
                            <label for="settingAboutCtaTitle">TIÊU ĐỀ CTA (2 DÒNG — DÒNG 2 IN NGHIÊNG)</label>
                            <textarea
                                id="settingAboutCtaTitle"
                                v-model="form.about_cta_title"
                                rows="2"
                                maxlength="200"
                                placeholder="Sẵn sàng đồng hành cùng&#10;dự án tiếp theo của bạn."
                            ></textarea>
                        </div>
                        <div class="field full">
                            <label for="settingAboutCtaDesc">MÔ TẢ CTA</label>
                            <textarea
                                id="settingAboutCtaDesc"
                                v-model="form.about_cta_description"
                                rows="3"
                                maxlength="800"
                            ></textarea>
                        </div>
                    </div>

                    <!-- STEP FOOTER NAV -->
                    <div class="studio-editor-foot">
                        <button
                            type="button"
                            class="btn"
                            :disabled="currentSectionIndex <= 0"
                            @click="goRelativeSection(-1)"
                        >
                            <FontAwesomeIcon icon="fa-solid fa-arrow-left" /> Phần trước
                        </button>
                        <button
                            v-if="currentSectionIndex < currentSections.length - 1"
                            type="button"
                            class="btn"
                            @click="goRelativeSection(1)"
                        >
                            Phần tiếp theo <FontAwesomeIcon icon="fa-solid fa-arrow-right" />
                        </button>
                        <button
                            v-else
                            type="submit"
                            class="btn primary"
                            :disabled="form.processing"
                        >
                            <FontAwesomeIcon icon="fa-solid fa-floppy-disk" />
                            {{ form.processing ? 'Đang lưu...' : 'Lưu toàn bộ cài đặt' }}
                        </button>
                    </div>
                </div>
            </div>

            <!-- ZONE 3: STICKY INTERACTIVE LIVE PREVIEW -->
            <aside class="studio-preview-col" aria-label="Xem trước trực quan giao diện khách hàng">
                <div class="studio-preview-card">
                    <div class="studio-preview-bar">
                        <div class="studio-browser-dots" aria-hidden="true">
                            <i></i><i></i><i></i>
                        </div>
                        <div class="studio-browser-url">
                            <FontAwesomeIcon icon="fa-solid fa-globe" />
                            <span>{{ previewUrlLabel }}</span>
                        </div>
                        <div class="studio-device-switch" role="group" aria-label="Chế độ màn hình xem trước">
                            <button
                                type="button"
                                :class="{ active: previewDevice === 'desktop' }"
                                title="Xem dạng máy tính"
                                @click="previewDevice = 'desktop'"
                            >
                                <FontAwesomeIcon icon="fa-solid fa-desktop" />
                            </button>
                            <button
                                type="button"
                                :class="{ active: previewDevice === 'mobile' }"
                                title="Xem dạng điện thoại"
                                @click="previewDevice = 'mobile'"
                            >
                                <FontAwesomeIcon icon="fa-solid fa-mobile-screen-button" />
                            </button>
                        </div>
                    </div>

                    <div class="studio-preview-viewport" :class="{ 'is-mobile': previewDevice === 'mobile' }">
                        <!-- PREVIEW FOR HOME TAB -->
                        <template v-if="activeTab === 'home'">
                            <div
                                class="pv-block hero-editorial-preview"
                                :class="{ 'is-focused': activeSection === 'home_hero' }"
                                @click="activeSection = 'home_hero'"
                            >
                                <span class="pv-tag">01 · Khối Hero</span>
                                <div class="hero-editorial-kicker">
                                    <span>{{ form.home_hero_kicker || 'THẾ HỆ MỚI' }}</span>
                                    <i></i>
                                </div>
                                <div class="hero-editorial-title">
                                    <div>{{ form.home_hero_title_line1 || 'CHUẨN MỰC' }}</div>
                                    <div v-if="form.home_hero_title_line2">{{ form.home_hero_title_line2 }}</div>
                                </div>
                                <p class="hero-editorial-tagline">{{ form.home_hero_tagline }}</p>
                                <div class="hero-editorial-pills">
                                    <span class="is-solid">Khám phá hồ sơ năng lực →</span>
                                    <span class="is-ghost">Danh mục sản phẩm →</span>
                                </div>
                            </div>

                            <div
                                class="pv-block pv-cream-section"
                                :class="{ 'is-focused': activeSection === 'home_manifesto' }"
                                @click="activeSection = 'home_manifesto'"
                            >
                                <span class="pv-tag is-dark">02 · Manifesto &amp; Giới thiệu</span>
                                <div class="pv-manifesto-grid">
                                    <div class="pv-manifesto-card">
                                        <div class="pv-manifesto-quote">
                                            <span>{{ manifestoLines[0] }}</span>
                                            <em v-if="manifestoLines[1]">{{ manifestoLines[1] }}</em>
                                        </div>
                                        <p>{{ form.home_manifesto_desc }}</p>
                                    </div>
                                    <div class="pv-about-copy">
                                        <small>VỀ CHÚNG TÔI</small>
                                        <h4>{{ form.home_about_heading }}</h4>
                                        <p>{{ form.home_about_lead }}</p>
                                    </div>
                                </div>
                            </div>

                            <div
                                class="pv-block pv-quote-banner"
                                :class="{ 'is-focused': activeSection === 'home_quote' }"
                                @click="activeSection = 'home_quote'"
                            >
                                <span class="pv-tag">03 · Trích dẫn cam kết</span>
                                <blockquote>“{{ form.home_quote_text }}”</blockquote>
                            </div>
                        </template>

                        <!-- PREVIEW FOR GENERAL / BRAND & CONTACT TAB -->
                        <template v-else-if="activeTab === 'general'">
                            <div class="crimson-preview-shell">
                                <div
                                    class="pv-block crimson-preview-header"
                                    :class="{ 'is-focused': activeSection === 'general_brand' }"
                                    @click="activeSection = 'general_brand'"
                                >
                                    <span class="pv-tag">01 · Header &amp; Logo</span>
                                    <div class="crimson-preview-brand">
                                        <img
                                            v-if="previewLogoUrl"
                                            :src="previewLogoUrl"
                                            :alt="form.company_name || 'Logo'"
                                            class="crimson-preview-logo"
                                        >
                                        <span v-else class="crimson-brand-dots is-sm" aria-hidden="true">
                                            <i></i><i></i><i></i><i></i>
                                        </span>
                                        <div>
                                            <strong>{{ (form.company_name || 'HVAC Mart').toUpperCase() }}</strong>
                                            <small v-if="form.company_tagline" class="pv-tagline-sub">{{ form.company_tagline }}</small>
                                        </div>
                                    </div>
                                    <span class="crimson-preview-cta">Báo giá →</span>
                                </div>

                                <div class="crimson-preview-footer">
                                    <div
                                        class="pv-block pv-subblock"
                                        :class="{ 'is-focused': activeSection === 'general_brand' }"
                                        @click="activeSection = 'general_brand'"
                                    >
                                        <p class="crimson-preview-desc">{{ form.footer_description }}</p>
                                    </div>

                                    <div
                                        class="pv-block crimson-preview-meta"
                                        :class="{ 'is-focused': activeSection === 'general_contact' }"
                                        @click="activeSection = 'general_contact'"
                                    >
                                        <span class="pv-tag">02 · Liên hệ</span>
                                        <span><FontAwesomeIcon icon="fa-solid fa-phone" /> {{ form.hotline }}</span>
                                        <span><FontAwesomeIcon icon="fa-solid fa-envelope" /> {{ form.contact_email }}</span>
                                        <span><FontAwesomeIcon icon="fa-solid fa-location-dot" /> {{ form.address }}</span>
                                        <span><FontAwesomeIcon icon="fa-solid fa-clock" /> {{ form.working_hours }}</span>
                                    </div>

                                    <div
                                        class="pv-block crimson-preview-foot-bar"
                                        :class="{ 'is-focused': activeSection === 'general_social' }"
                                        @click="activeSection = 'general_social'"
                                    >
                                        <span class="pv-tag">03 · MXH</span>
                                        <span>{{ form.copyright_text }}</span>
                                        <div class="pv-social-pills">
                                            <span :title="form.facebook_url">Facebook</span>
                                            <span :title="form.linkedin_url">LinkedIn</span>
                                            <span :title="form.zalo_url">Zalo</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <!-- PREVIEW FOR ABOUT US TAB -->
                        <template v-else>
                            <div
                                class="pv-block pv-about-hero"
                                :class="{ 'is-focused': activeSection === 'about_intro' }"
                                @click="activeSection = 'about_intro'"
                            >
                                <span class="pv-tag">01 · Mở đầu &amp; Hồ sơ</span>
                                <small>{{ form.about_intro_eyebrow }}</small>
                                <h4>{{ form.about_intro_title || 'Về chúng tôi' }}</h4>
                                <p>{{ form.about_intro_description }}</p>
                                <div class="pv-dossier-mini">
                                    <strong>{{ form.about_story_title }}</strong>
                                    <p>{{ form.about_story_paragraph_1 }}</p>
                                    <div class="pv-dossier-pill">
                                        <b>{{ form.about_dossier_title }}</b>
                                        <span>{{ form.about_dossier_description }}</span>
                                    </div>
                                </div>
                            </div>

                            <div
                                class="pv-block pv-cream-section"
                                :class="{ 'is-focused': activeSection === 'about_philosophy' }"
                                @click="activeSection = 'about_philosophy'"
                            >
                                <span class="pv-tag is-dark">02 · Định hướng ({{ activePhilosophyLabel }})</span>
                                <div class="pv-phil-title">{{ activePhilosophyPreview.title }}</div>
                                <p class="pv-phil-summary">{{ activePhilosophyPreview.summary }}</p>
                                <ul v-if="activePhilosophyPreview.points.length" class="pv-phil-points">
                                    <li v-for="(pt, i) in activePhilosophyPreview.points.slice(0, 4)" :key="i">{{ pt }}</li>
                                </ul>
                            </div>

                            <div
                                class="pv-block pv-cream-section"
                                :class="{ 'is-focused': activeSection === 'about_milestones' }"
                                @click="activeSection = 'about_milestones'"
                            >
                                <span class="pv-tag is-dark">03 · Lộ trình ({{ form.about_milestones_list.length }} mốc)</span>
                                <div class="pv-timeline">
                                    <div v-for="(m, idx) in form.about_milestones_list.slice(0, 4)" :key="idx" class="pv-timeline-item">
                                        <b>{{ m.step || `MỐC ${idx + 1}` }}</b>
                                        <strong>{{ m.title || 'Chưa nhập tiêu đề' }}</strong>
                                        <small>{{ m.desc }}</small>
                                    </div>
                                </div>
                            </div>

                            <div
                                class="pv-block pv-cream-section"
                                :class="{ 'is-focused': activeSection === 'about_faqs' }"
                                @click="activeSection = 'about_faqs'"
                            >
                                <span class="pv-tag is-dark">04 · FAQ ({{ form.about_faqs_list.length }} câu hỏi)</span>
                                <div class="pv-faq-list">
                                    <div v-for="(f, idx) in form.about_faqs_list.slice(0, 3)" :key="idx" class="pv-faq-item">
                                        <strong>{{ f.question || `Câu hỏi #${idx + 1}` }}</strong>
                                        <small>{{ f.answer }}</small>
                                    </div>
                                </div>
                            </div>

                            <div
                                class="pv-block pv-quote-banner"
                                :class="{ 'is-focused': activeSection === 'about_cta' }"
                                @click="activeSection = 'about_cta'"
                            >
                                <span class="pv-tag">05 · Khối CTA cuối trang</span>
                                <div class="pv-cta-title">{{ form.about_cta_title }}</div>
                                <p class="pv-cta-desc">{{ form.about_cta_description }}</p>
                            </div>
                        </template>
                    </div>
                </div>
            </aside>
        </form>
    </AdminLayout>
</template>

<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref } from 'vue';
import AdminLayout from '../../layout/AdminLayout.Vue';

type MilestoneItem = {
    step: string;
    title: string;
    desc: string;
};

type FaqItem = {
    question: string;
    answer: string;
};

type SiteSettingsMap = {
    site_logo?: string;
    company_name: string;
    company_tagline: string;
    announcement_text?: string;
    footer_description: string;
    copyright_text: string;
    hotline: string;
    zalo_phone: string;
    contact_email: string;
    address: string;
    working_hours: string;
    facebook_url: string;
    linkedin_url: string;
    zalo_url: string;
    home_hero_kicker?: string;
    home_hero_title_line1?: string;
    home_hero_title_line2?: string;
    home_hero_tagline?: string;
    home_manifesto_quote?: string;
    home_manifesto_desc?: string;
    home_about_heading?: string;
    home_about_lead?: string;
    home_quote_text?: string;
    about_intro_eyebrow?: string;
    about_intro_title?: string;
    about_intro_description?: string;
    about_story_title?: string;
    about_story_paragraph_1?: string;
    about_story_paragraph_2?: string;
    about_dossier_title?: string;
    about_dossier_description?: string;
    about_vision_title?: string;
    about_vision_summary?: string;
    about_vision_points?: string;
    about_mission_title?: string;
    about_mission_summary?: string;
    about_mission_points?: string;
    about_values_title?: string;
    about_values_summary?: string;
    about_values_points?: string;
    about_milestones?: string;
    about_faqs?: string;
    about_cta_title?: string;
    about_cta_description?: string;
};

type SiteSettingsForm = {
    site_logo: string;
    site_logo_file: File | null;
    company_name: string;
    company_tagline: string;
    footer_description: string;
    copyright_text: string;
    hotline: string;
    zalo_phone: string;
    contact_email: string;
    address: string;
    working_hours: string;
    facebook_url: string;
    linkedin_url: string;
    zalo_url: string;
    home_hero_kicker: string;
    home_hero_title_line1: string;
    home_hero_title_line2: string;
    home_hero_tagline: string;
    home_manifesto_quote: string;
    home_manifesto_desc: string;
    home_about_heading: string;
    home_about_lead: string;
    home_quote_text: string;
    about_intro_eyebrow: string;
    about_intro_title: string;
    about_intro_description: string;
    about_story_title: string;
    about_story_paragraph_1: string;
    about_story_paragraph_2: string;
    about_dossier_title: string;
    about_dossier_description: string;
    about_vision_title: string;
    about_vision_summary: string;
    about_vision_points: string;
    about_mission_title: string;
    about_mission_summary: string;
    about_mission_points: string;
    about_values_title: string;
    about_values_summary: string;
    about_values_points: string;
    about_milestones_list: MilestoneItem[];
    about_faqs_list: FaqItem[];
    about_cta_title: string;
    about_cta_description: string;
};

type AdminStat = {
    label: string;
    count: number;
    description: string;
};

type PageTabId = 'home' | 'general' | 'about';
type SectionId =
    | 'home_hero'
    | 'home_manifesto'
    | 'home_quote'
    | 'general_brand'
    | 'general_contact'
    | 'general_social'
    | 'about_intro'
    | 'about_philosophy'
    | 'about_milestones'
    | 'about_faqs'
    | 'about_cta';

type SectionDef = {
    id: SectionId;
    label: string;
    meta: string;
    description: string;
};

const props = defineProps<{
    settings: SiteSettingsMap;
    defaults: SiteSettingsMap;
    stats: AdminStat[];
    openRequestsCount: number;
    chatUnreadCount?: number;
    supportProjectsCount?: number;
}>();

const activeTab = ref<PageTabId>('home');
const activeSection = ref<SectionId>('home_hero');
const activePhilosophyTab = ref<'vision' | 'mission' | 'values'>('vision');
const previewDevice = ref<'desktop' | 'mobile'>('desktop');

function parseMilestones(raw?: string, fallbackRaw?: string): MilestoneItem[] {
    for (const source of [raw, fallbackRaw]) {
        if (!source) {
            continue;
        }
        try {
            const parsed = JSON.parse(source);
            if (Array.isArray(parsed) && parsed.length > 0) {
                return parsed.map((item, idx) => ({
                    step: String(item?.step ?? `GIAI ĐOẠN ${String(idx + 1).padStart(2, '0')}`),
                    title: String(item?.title ?? ''),
                    desc: String(item?.desc ?? ''),
                }));
            }
        } catch {
            // Try fallback
        }
    }

    return [{ step: 'GIAI ĐOẠN 01', title: '', desc: '' }];
}

function parseFaqs(raw?: string, fallbackRaw?: string): FaqItem[] {
    for (const source of [raw, fallbackRaw]) {
        if (!source) {
            continue;
        }
        try {
            const parsed = JSON.parse(source);
            if (Array.isArray(parsed) && parsed.length > 0) {
                return parsed.map((item) => ({
                    question: String(item?.question ?? ''),
                    answer: String(item?.answer ?? ''),
                }));
            }
        } catch {
            // Try fallback
        }
    }

    return [{ question: '', answer: '' }];
}

const logoFileInputRef = ref<HTMLInputElement | null>(null);
const localLogoPreview = ref<string | null>(null);

const form = useForm<SiteSettingsForm>({
    site_logo: props.settings.site_logo ?? '',
    site_logo_file: null,
    company_name: props.settings.company_name,
    company_tagline: props.settings.company_tagline ?? '',
    footer_description: props.settings.footer_description,
    copyright_text: props.settings.copyright_text,
    hotline: props.settings.hotline,
    zalo_phone: props.settings.zalo_phone,
    contact_email: props.settings.contact_email,
    address: props.settings.address,
    working_hours: props.settings.working_hours,
    facebook_url: props.settings.facebook_url,
    linkedin_url: props.settings.linkedin_url,
    zalo_url: props.settings.zalo_url,
    home_hero_kicker: props.settings.home_hero_kicker ?? props.defaults.home_hero_kicker ?? '',
    home_hero_title_line1: props.settings.home_hero_title_line1 ?? props.defaults.home_hero_title_line1 ?? '',
    home_hero_title_line2: props.settings.home_hero_title_line2 ?? props.defaults.home_hero_title_line2 ?? '',
    home_hero_tagline: props.settings.home_hero_tagline ?? props.defaults.home_hero_tagline ?? '',
    home_manifesto_quote: props.settings.home_manifesto_quote ?? props.defaults.home_manifesto_quote ?? '',
    home_manifesto_desc: props.settings.home_manifesto_desc ?? props.defaults.home_manifesto_desc ?? '',
    home_about_heading: props.settings.home_about_heading ?? props.defaults.home_about_heading ?? '',
    home_about_lead: props.settings.home_about_lead ?? props.defaults.home_about_lead ?? '',
    home_quote_text: props.settings.home_quote_text ?? props.defaults.home_quote_text ?? '',
    about_intro_eyebrow: props.settings.about_intro_eyebrow ?? props.defaults.about_intro_eyebrow ?? '',
    about_intro_title: props.settings.about_intro_title ?? props.defaults.about_intro_title ?? '',
    about_intro_description: props.settings.about_intro_description ?? props.defaults.about_intro_description ?? '',
    about_story_title: props.settings.about_story_title ?? props.defaults.about_story_title ?? '',
    about_story_paragraph_1: props.settings.about_story_paragraph_1 ?? props.defaults.about_story_paragraph_1 ?? '',
    about_story_paragraph_2: props.settings.about_story_paragraph_2 ?? props.defaults.about_story_paragraph_2 ?? '',
    about_dossier_title: props.settings.about_dossier_title ?? props.defaults.about_dossier_title ?? '',
    about_dossier_description: props.settings.about_dossier_description ?? props.defaults.about_dossier_description ?? '',
    about_vision_title: props.settings.about_vision_title ?? props.defaults.about_vision_title ?? '',
    about_vision_summary: props.settings.about_vision_summary ?? props.defaults.about_vision_summary ?? '',
    about_vision_points: props.settings.about_vision_points ?? props.defaults.about_vision_points ?? '',
    about_mission_title: props.settings.about_mission_title ?? props.defaults.about_mission_title ?? '',
    about_mission_summary: props.settings.about_mission_summary ?? props.defaults.about_mission_summary ?? '',
    about_mission_points: props.settings.about_mission_points ?? props.defaults.about_mission_points ?? '',
    about_values_title: props.settings.about_values_title ?? props.defaults.about_values_title ?? '',
    about_values_summary: props.settings.about_values_summary ?? props.defaults.about_values_summary ?? '',
    about_values_points: props.settings.about_values_points ?? props.defaults.about_values_points ?? '',
    about_milestones_list: parseMilestones(props.settings.about_milestones, props.defaults.about_milestones),
    about_faqs_list: parseFaqs(props.settings.about_faqs, props.defaults.about_faqs),
    about_cta_title: props.settings.about_cta_title ?? props.defaults.about_cta_title ?? '',
    about_cta_description: props.settings.about_cta_description ?? props.defaults.about_cta_description ?? '',
});

const isFormDirty = computed(() => form.isDirty || Boolean(form.site_logo_file));

const pageTabs = [
    { id: 'home' as PageTabId, title: 'Trang chủ', subtitle: 'Hero, Manifesto & Trích dẫn', icon: 'fa-solid fa-house', sectionsCount: 3 },
    { id: 'general' as PageTabId, title: 'Thương hiệu & Liên hệ', subtitle: 'Logo, Hotline, Footer & MXH', icon: 'fa-solid fa-building', sectionsCount: 3 },
    { id: 'about' as PageTabId, title: 'Trang Về chúng tôi', subtitle: 'Hồ sơ, Định hướng, Lộ trình, FAQ', icon: 'fa-solid fa-users', sectionsCount: 5 },
];

const sectionsByTab = computed<Record<PageTabId, SectionDef[]>>(() => ({
    home: [
        {
            id: 'home_hero',
            label: 'Khối Hero mở đầu',
            meta: 'Kicker · Tiêu đề lớn · Tagline',
            description: 'Màn hình đầu tiên khách nhìn thấy khi truy cập trang chủ.',
        },
        {
            id: 'home_manifesto',
            label: 'Manifesto & Giới thiệu',
            meta: 'Khẩu hiệu · Đoạn mở đầu',
            description: 'Khối định vị thương hiệu và đoạn tóm tắt Về chúng tôi ngay trên Trang chủ.',
        },
        {
            id: 'home_quote',
            label: 'Trích dẫn cam kết',
            meta: 'Câu tuyên ngôn cuối quy trình',
            description: 'Câu trích dẫn nổi bật tạo điểm nhấn niềm tin ở cuối phần quy trình.',
        },
    ],
    general: [
        {
            id: 'general_brand',
            label: 'Logo & Nhận diện',
            meta: form.company_name || 'Thương hiệu',
            description: 'Đồng bộ trên Header, Footer và các mẫu báo giá PDF.',
        },
        {
            id: 'general_contact',
            label: 'Hotline & Địa chỉ',
            meta: form.hotline || 'Thông tin liên hệ',
            description: 'Hiển thị trên Footer, trang Liên hệ và nút gọi nhanh/Zalo nổi.',
        },
        {
            id: 'general_social',
            label: 'Mạng xã hội',
            meta: 'Facebook · LinkedIn · Zalo',
            description: 'Đường dẫn liên kết nhanh đến các kênh tương tác chính thức.',
        },
    ],
    about: [
        {
            id: 'about_intro',
            label: 'Mở đầu & Hồ sơ',
            meta: 'Tiêu đề · 2 đoạn giới thiệu',
            description: 'Phần giới thiệu tổng quan doanh nghiệp và năng lực thực thi.',
        },
        {
            id: 'about_philosophy',
            label: 'Định hướng phát triển',
            meta: 'Tầm nhìn · Sứ mệnh · Giá trị',
            description: 'Chỉnh sửa từng tab Tầm nhìn, Sứ mệnh và Giá trị cốt lõi.',
        },
        {
            id: 'about_milestones',
            label: 'Lộ trình phát triển',
            meta: `${form.about_milestones_list.length} cột mốc`,
            description: 'Dòng thời gian các giai đoạn phát triển — có thể thêm hoặc xóa.',
        },
        {
            id: 'about_faqs',
            label: 'Câu hỏi thường gặp (FAQ)',
            meta: `${form.about_faqs_list.length} câu hỏi`,
            description: 'Giải đáp thắc mắc phổ biến của khách hàng & nhà thầu.',
        },
        {
            id: 'about_cta',
            label: 'Khối CTA cuối trang',
            meta: 'Kêu gọi liên hệ dự án',
            description: 'Lời mời hợp tác nằm ở cuối trang Về chúng tôi.',
        },
    ],
}));

const currentSections = computed(() => sectionsByTab.value[activeTab.value]);
const currentSectionIndex = computed(() => Math.max(0, currentSections.value.findIndex((s) => s.id === activeSection.value)));
const currentSectionObj = computed(() => currentSections.value[currentSectionIndex.value] ?? currentSections.value[0]);

function selectPageTab(tabId: PageTabId): void {
    activeTab.value = tabId;
    activeSection.value = sectionsByTab.value[tabId][0].id;
}

function goRelativeSection(delta: number): void {
    const nextIdx = currentSectionIndex.value + delta;
    if (nextIdx >= 0 && nextIdx < currentSections.value.length) {
        activeSection.value = currentSections.value[nextIdx].id;
    }
}

const previewUrlLabel = computed(() => {
    if (activeTab.value === 'about') {
        return 'hvacmart.io.vn/about-us';
    }
    if (activeTab.value === 'general') {
        return 'hvacmart.io.vn — Header & Footer';
    }

    return 'hvacmart.io.vn/';
});

const manifestoLines = computed(() => (form.home_manifesto_quote || 'Less loss.\nMore life.').split(/\r?\n/));

const activePhilosophyLabel = computed(() => {
    if (activePhilosophyTab.value === 'mission') {
        return 'Sứ mệnh';
    }
    if (activePhilosophyTab.value === 'values') {
        return 'Giá trị cốt lõi';
    }

    return 'Tầm nhìn';
});

const activePhilosophyPreview = computed(() => {
    if (activePhilosophyTab.value === 'mission') {
        return {
            title: form.about_mission_title,
            summary: form.about_mission_summary,
            points: form.about_mission_points.split(/\r?\n/).map((s) => s.trim()).filter(Boolean),
        };
    }
    if (activePhilosophyTab.value === 'values') {
        return {
            title: form.about_values_title,
            summary: form.about_values_summary,
            points: form.about_values_points.split(/\r?\n/).map((s) => s.trim()).filter(Boolean),
        };
    }

    return {
        title: form.about_vision_title,
        summary: form.about_vision_summary,
        points: form.about_vision_points.split(/\r?\n/).map((s) => s.trim()).filter(Boolean),
    };
});

const previewLogoUrl = computed<string>(() => {
    if (localLogoPreview.value) {
        return localLogoPreview.value;
    }

    const raw = (form.site_logo || '').trim();
    if (!raw) {
        return '';
    }

    if (raw.startsWith('data:') || raw.startsWith('http://') || raw.startsWith('https://') || raw.startsWith('/')) {
        return raw;
    }

    return `/storage/${raw}`;
});

function revokeLocalPreview(): void {
    if (localLogoPreview.value) {
        URL.revokeObjectURL(localLogoPreview.value);
        localLogoPreview.value = null;
    }
}

function onSelectLogoFile(event: Event): void {
    const input = event.target as HTMLInputElement | null;
    const file = input?.files?.[0] ?? null;
    revokeLocalPreview();

    if (!file) {
        form.site_logo_file = null;
        return;
    }

    form.site_logo_file = file;
    localLogoPreview.value = URL.createObjectURL(file);
}

function onManualLogoUrlInput(): void {
    if (form.site_logo_file) {
        form.site_logo_file = null;
        revokeLocalPreview();
        if (logoFileInputRef.value) {
            logoFileInputRef.value.value = '';
        }
    }
}

function clearSiteLogo(): void {
    form.site_logo = '';
    form.site_logo_file = null;
    revokeLocalPreview();
    if (logoFileInputRef.value) {
        logoFileInputRef.value.value = '';
    }
}

function addMilestone(): void {
    if (form.about_milestones_list.length >= 10) {
        return;
    }
    const nextNum = String(form.about_milestones_list.length + 1).padStart(2, '0');
    form.about_milestones_list.push({
        step: `GIAI ĐOẠN ${nextNum}`,
        title: '',
        desc: '',
    });
}

function removeMilestone(idx: number): void {
    if (form.about_milestones_list.length <= 1) {
        return;
    }
    form.about_milestones_list.splice(idx, 1);
}

function addFaq(): void {
    if (form.about_faqs_list.length >= 15) {
        return;
    }
    form.about_faqs_list.push({
        question: '',
        answer: '',
    });
}

function removeFaq(idx: number): void {
    if (form.about_faqs_list.length <= 1) {
        return;
    }
    form.about_faqs_list.splice(idx, 1);
}

onBeforeUnmount(() => {
    revokeLocalPreview();
});

function restoreCurrentSection(): void {
    switch (activeSection.value) {
        case 'home_hero':
            form.home_hero_kicker = props.defaults.home_hero_kicker ?? '';
            form.home_hero_title_line1 = props.defaults.home_hero_title_line1 ?? '';
            form.home_hero_title_line2 = props.defaults.home_hero_title_line2 ?? '';
            form.home_hero_tagline = props.defaults.home_hero_tagline ?? '';
            break;
        case 'home_manifesto':
            form.home_manifesto_quote = props.defaults.home_manifesto_quote ?? '';
            form.home_manifesto_desc = props.defaults.home_manifesto_desc ?? '';
            form.home_about_heading = props.defaults.home_about_heading ?? '';
            form.home_about_lead = props.defaults.home_about_lead ?? '';
            break;
        case 'home_quote':
            form.home_quote_text = props.defaults.home_quote_text ?? '';
            break;
        case 'general_brand':
            clearSiteLogo();
            form.site_logo = props.defaults.site_logo ?? '';
            form.company_name = props.defaults.company_name;
            form.company_tagline = props.defaults.company_tagline ?? '';
            form.footer_description = props.defaults.footer_description;
            form.copyright_text = props.defaults.copyright_text;
            break;
        case 'general_contact':
            form.hotline = props.defaults.hotline;
            form.zalo_phone = props.defaults.zalo_phone;
            form.contact_email = props.defaults.contact_email;
            form.address = props.defaults.address;
            form.working_hours = props.defaults.working_hours;
            break;
        case 'general_social':
            form.facebook_url = props.defaults.facebook_url;
            form.linkedin_url = props.defaults.linkedin_url;
            form.zalo_url = props.defaults.zalo_url;
            break;
        case 'about_intro':
            form.about_intro_eyebrow = props.defaults.about_intro_eyebrow ?? '';
            form.about_intro_title = props.defaults.about_intro_title ?? '';
            form.about_intro_description = props.defaults.about_intro_description ?? '';
            form.about_story_title = props.defaults.about_story_title ?? '';
            form.about_story_paragraph_1 = props.defaults.about_story_paragraph_1 ?? '';
            form.about_story_paragraph_2 = props.defaults.about_story_paragraph_2 ?? '';
            form.about_dossier_title = props.defaults.about_dossier_title ?? '';
            form.about_dossier_description = props.defaults.about_dossier_description ?? '';
            break;
        case 'about_philosophy':
            form.about_vision_title = props.defaults.about_vision_title ?? '';
            form.about_vision_summary = props.defaults.about_vision_summary ?? '';
            form.about_vision_points = props.defaults.about_vision_points ?? '';
            form.about_mission_title = props.defaults.about_mission_title ?? '';
            form.about_mission_summary = props.defaults.about_mission_summary ?? '';
            form.about_mission_points = props.defaults.about_mission_points ?? '';
            form.about_values_title = props.defaults.about_values_title ?? '';
            form.about_values_summary = props.defaults.about_values_summary ?? '';
            form.about_values_points = props.defaults.about_values_points ?? '';
            break;
        case 'about_milestones':
            form.about_milestones_list = parseMilestones(props.defaults.about_milestones);
            break;
        case 'about_faqs':
            form.about_faqs_list = parseFaqs(props.defaults.about_faqs);
            break;
        case 'about_cta':
            form.about_cta_title = props.defaults.about_cta_title ?? '';
            form.about_cta_description = props.defaults.about_cta_description ?? '';
            break;
    }
}

function restoreDefaults(): void {
    clearSiteLogo();

    form.site_logo = props.defaults.site_logo ?? '';
    form.company_name = props.defaults.company_name;
    form.company_tagline = props.defaults.company_tagline ?? '';
    form.footer_description = props.defaults.footer_description;
    form.copyright_text = props.defaults.copyright_text;
    form.hotline = props.defaults.hotline;
    form.zalo_phone = props.defaults.zalo_phone;
    form.contact_email = props.defaults.contact_email;
    form.address = props.defaults.address;
    form.working_hours = props.defaults.working_hours;
    form.facebook_url = props.defaults.facebook_url;
    form.linkedin_url = props.defaults.linkedin_url;
    form.zalo_url = props.defaults.zalo_url;

    form.home_hero_kicker = props.defaults.home_hero_kicker ?? '';
    form.home_hero_title_line1 = props.defaults.home_hero_title_line1 ?? '';
    form.home_hero_title_line2 = props.defaults.home_hero_title_line2 ?? '';
    form.home_hero_tagline = props.defaults.home_hero_tagline ?? '';
    form.home_manifesto_quote = props.defaults.home_manifesto_quote ?? '';
    form.home_manifesto_desc = props.defaults.home_manifesto_desc ?? '';
    form.home_about_heading = props.defaults.home_about_heading ?? '';
    form.home_about_lead = props.defaults.home_about_lead ?? '';
    form.home_quote_text = props.defaults.home_quote_text ?? '';

    form.about_intro_eyebrow = props.defaults.about_intro_eyebrow ?? '';
    form.about_intro_title = props.defaults.about_intro_title ?? '';
    form.about_intro_description = props.defaults.about_intro_description ?? '';
    form.about_story_title = props.defaults.about_story_title ?? '';
    form.about_story_paragraph_1 = props.defaults.about_story_paragraph_1 ?? '';
    form.about_story_paragraph_2 = props.defaults.about_story_paragraph_2 ?? '';
    form.about_dossier_title = props.defaults.about_dossier_title ?? '';
    form.about_dossier_description = props.defaults.about_dossier_description ?? '';
    form.about_vision_title = props.defaults.about_vision_title ?? '';
    form.about_vision_summary = props.defaults.about_vision_summary ?? '';
    form.about_vision_points = props.defaults.about_vision_points ?? '';
    form.about_mission_title = props.defaults.about_mission_title ?? '';
    form.about_mission_summary = props.defaults.about_mission_summary ?? '';
    form.about_mission_points = props.defaults.about_mission_points ?? '';
    form.about_values_title = props.defaults.about_values_title ?? '';
    form.about_values_summary = props.defaults.about_values_summary ?? '';
    form.about_values_points = props.defaults.about_values_points ?? '';
    form.about_milestones_list = parseMilestones(props.defaults.about_milestones);
    form.about_faqs_list = parseFaqs(props.defaults.about_faqs);
    form.about_cta_title = props.defaults.about_cta_title ?? '';
    form.about_cta_description = props.defaults.about_cta_description ?? '';
}

function submitSettings(): void {
    if (form.site_logo_file) {
        form.post('/admin/settings', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                form.site_logo_file = null;
                revokeLocalPreview();
                if (logoFileInputRef.value) {
                    logoFileInputRef.value.value = '';
                }
            },
        });

        return;
    }

    form.put('/admin/settings', {
        preserveScroll: true,
    });
}
</script>

<style scoped>
/* Status Pill */
.studio-status-pill {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 7px 12px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 600;
    background: #ecfdf5;
    color: #047857;
    border: 1px solid #d1fae5;
    white-space: nowrap;
}

.studio-status-pill i {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: #10b981;
}

.studio-status-pill.is-dirty {
    background: #fffbeb;
    color: #b45309;
    border-color: #fde68a;
}

.studio-status-pill.is-dirty i {
    background: #f59e0b;
}

/* Top Page Switcher */
.studio-page-tabs {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 10px;
    margin: 14px 0 18px;
}

.studio-page-tab {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 14px;
    border-radius: 12px;
    border: 1px solid #e4e4e7;
    background: #ffffff;
    color: #09090b;
    text-align: left;
    cursor: pointer;
    transition: border-color 0.18s ease, background 0.18s ease, box-shadow 0.18s ease;
}

.studio-page-tab:hover {
    border-color: #18181b;
    background: #fafafa;
}

.studio-page-tab.is-active {
    border-color: #18181b;
    background: #18181b;
    color: #ffffff;
    box-shadow: 0 4px 14px rgba(9, 9, 11, 0.12);
}

.studio-page-tab-icon {
    width: 36px;
    height: 36px;
    border-radius: 9px;
    background: #f4f4f5;
    color: #18181b;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
    flex-shrink: 0;
}

.studio-page-tab.is-active .studio-page-tab-icon {
    background: rgba(255, 255, 255, 0.14);
    color: #ffffff;
}

.studio-page-tab-copy {
    display: flex;
    flex-direction: column;
    gap: 2px;
    min-width: 0;
    flex: 1;
}

.studio-page-tab-copy strong {
    font-size: 13.5px;
    font-weight: 600;
    line-height: 1.25;
}

.studio-page-tab-copy small {
    font-size: 11.5px;
    color: #71717a;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.studio-page-tab.is-active .studio-page-tab-copy small {
    color: #a1a1aa;
}

.studio-page-tab-count {
    font-size: 11px;
    font-weight: 600;
    padding: 3px 8px;
    border-radius: 999px;
    background: #f4f4f5;
    color: #52525b;
    white-space: nowrap;
}

.studio-page-tab.is-active .studio-page-tab-count {
    background: rgba(255, 255, 255, 0.16);
    color: #ffffff;
}

/* 3-Zone Studio Workspace */
.studio-workspace {
    display: grid;
    grid-template-columns: 225px minmax(0, 1.08fr) minmax(350px, 0.92fr);
    gap: 16px;
    align-items: start;
}

/* Zone 1: Outline Navigator */
.studio-outline {
    position: sticky;
    top: 80px;
    background: #ffffff;
    border: 1px solid #e4e4e7;
    border-radius: 12px;
    padding: 14px;
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.studio-outline-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding-bottom: 10px;
    border-bottom: 1px solid #f4f4f5;
}

.studio-outline-head span {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: #71717a;
}

.studio-outline-head small {
    font-size: 11px;
    color: #a1a1aa;
}

.studio-outline-list {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.studio-outline-item {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 9px 10px;
    border-radius: 9px;
    border: 1px solid transparent;
    background: transparent;
    text-align: left;
    cursor: pointer;
    transition: background 0.16s ease, border-color 0.16s ease;
}

.studio-outline-item:hover {
    background: #f4f4f5;
}

.studio-outline-item.is-active {
    background: #18181b;
    color: #ffffff;
}

.studio-outline-num {
    width: 22px;
    height: 22px;
    border-radius: 6px;
    background: #f4f4f5;
    color: #52525b;
    font-size: 10.5px;
    font-weight: 700;
    display: grid;
    place-items: center;
    flex-shrink: 0;
    margin-top: 1px;
}

.studio-outline-item.is-active .studio-outline-num {
    background: rgba(255, 255, 255, 0.18);
    color: #ffffff;
}

.studio-outline-copy {
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.studio-outline-copy strong {
    font-size: 12.5px;
    font-weight: 600;
    color: #09090b;
    line-height: 1.3;
}

.studio-outline-copy small {
    font-size: 11px;
    color: #71717a;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.studio-outline-item.is-active .studio-outline-copy strong {
    color: #ffffff;
}

.studio-outline-item.is-active .studio-outline-copy small {
    color: #a1a1aa;
}

.studio-outline-tip {
    padding: 10px 11px;
    border-radius: 9px;
    background: #fafafa;
    border: 1px solid #f4f4f5;
    font-size: 11.5px;
    line-height: 1.5;
    color: #52525b;
}

.studio-outline-tip b {
    display: block;
    color: #09090b;
    margin-bottom: 3px;
}

.studio-outline-tip p {
    margin: 0;
}

/* Zone 2: Focused Editor */
.studio-editor-card {
    background: #ffffff;
    border: 1px solid #e4e4e7;
    border-radius: 12px;
    padding: 20px;
    display: flex;
    flex-direction: column;
    gap: 18px;
}

.studio-editor-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
    padding-bottom: 14px;
    border-bottom: 1px solid #f4f4f5;
}

.studio-step-kicker {
    display: inline-block;
    font-size: 10.5px;
    font-weight: 700;
    letter-spacing: 0.08em;
    color: #71717a;
    margin-bottom: 4px;
}

.studio-editor-head h3 {
    margin: 0;
    font-size: 18px;
    font-weight: 700;
    color: #09090b;
}

.studio-editor-head p {
    margin: 4px 0 0;
    font-size: 12.5px;
    color: #71717a;
}

.studio-editor-foot {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding-top: 14px;
    border-top: 1px solid #f4f4f5;
}

.studio-subtab-section,
.studio-repeater-wrap {
    display: flex;
    flex-direction: column;
    gap: 14px;
}

.studio-repeater-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    font-size: 12.5px;
    color: #52525b;
}

.subtab-pills {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}

.subtab-pill {
    padding: 7px 14px;
    border-radius: 999px;
    border: 1px solid #e4e4e7;
    background: #ffffff;
    color: #27272a;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.18s ease, color 0.18s ease, border-color 0.18s ease;
}

.subtab-pill:hover {
    border-color: #18181b;
    background: #18181b;
    color: #ffffff;
}

.subtab-pill.is-active {
    border-color: #18181b;
    background: #18181b;
    color: #ffffff;
}

.repeater-list {
    display: grid;
    gap: 12px;
}

.repeater-item {
    padding: 14px;
    border-radius: 10px;
    border: 1px solid #e4e4e7;
    background: #fafafa;
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.repeater-item-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}

.repeater-item-head strong {
    font-size: 12.5px;
    color: #09090b;
}

/* Zone 3: Sticky Interactive Browser Preview */
.studio-preview-col {
    position: sticky;
    top: 80px;
}

.studio-preview-card {
    background: #ffffff;
    border: 1px solid #e4e4e7;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 8px 28px rgba(9, 9, 11, 0.06);
}

.studio-preview-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 10px 12px;
    background: #fafafa;
    border-bottom: 1px solid #e4e4e7;
}

.studio-browser-dots {
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.studio-browser-dots i {
    width: 9px;
    height: 9px;
    border-radius: 50%;
    background: #d4d4d8;
    display: block;
}

.studio-browser-url {
    flex: 1;
    min-width: 0;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 10px;
    border-radius: 6px;
    background: #ffffff;
    border: 1px solid #e4e4e7;
    font-size: 11px;
    color: #52525b;
    overflow: hidden;
}

.studio-browser-url span {
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.studio-device-switch {
    display: inline-flex;
    padding: 2px;
    border-radius: 7px;
    background: #f4f4f5;
    border: 1px solid #e4e4e7;
}

.studio-device-switch button {
    border: 0;
    background: transparent;
    color: #71717a;
    width: 26px;
    height: 24px;
    border-radius: 5px;
    display: grid;
    place-items: center;
    font-size: 11px;
    cursor: pointer;
}

.studio-device-switch button.active {
    background: #ffffff;
    color: #09090b;
    box-shadow: 0 1px 2px rgba(9, 9, 11, 0.08);
}

.studio-preview-viewport {
    padding: 14px;
    background: #f4f4f5;
    max-height: calc(100vh - 155px);
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    gap: 10px;
    transition: max-width 0.2s ease;
}

.studio-preview-viewport.is-mobile {
    max-width: 340px;
    margin: 0 auto;
}

/* Interactive Clickable Preview Blocks */
.pv-block {
    position: relative;
    cursor: pointer;
    border-radius: 10px;
    transition: outline-color 0.16s ease, box-shadow 0.16s ease, transform 0.16s ease;
    outline: 2px solid transparent;
    outline-offset: 2px;
}

.pv-block:hover {
    outline-color: rgba(24, 24, 27, 0.35);
}

.pv-block.is-focused {
    outline-color: #18181b;
    box-shadow: 0 0 0 4px rgba(24, 24, 27, 0.09);
}

.pv-tag {
    display: inline-block;
    font-size: 9.5px;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    padding: 2px 7px;
    border-radius: 999px;
    background: rgba(255, 240, 220, 0.16);
    color: #fff0dc;
    margin-bottom: 6px;
    width: fit-content;
}

.pv-tag.is-dark {
    background: rgba(121, 11, 19, 0.1);
    color: #790b13;
}

/* Storefront Crimson Preview Styles (preserved authentic storefront palette) */
.crimson-logo-bg {
    background: #69080f;
    border-color: rgba(255, 240, 220, 0.35);
}

.crimson-brand-dots {
    display: grid;
    grid-template-columns: repeat(2, 10px);
    gap: 5px;
}

.crimson-brand-dots i {
    display: block;
    width: 10px;
    height: 10px;
    border-radius: 2.5px;
    background: #fff0dc;
}

.crimson-brand-dots.is-sm {
    grid-template-columns: repeat(2, 6px);
    gap: 3px;
}

.crimson-brand-dots.is-sm i {
    width: 6px;
    height: 6px;
    border-radius: 1.5px;
}

.hero-editorial-preview {
    padding: 18px;
    background: radial-gradient(circle at 80% 25%, #96141e 0%, #790b13 55%, #5a070d 100%);
    color: #fff0dc;
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.hero-editorial-kicker {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 9.5px;
    font-weight: 700;
    letter-spacing: 0.16em;
    color: rgba(255, 240, 220, 0.85);
}

.hero-editorial-kicker i {
    display: block;
    width: 28px;
    height: 1px;
    background: rgba(255, 240, 220, 0.45);
}

.hero-editorial-title {
    font-size: 22px;
    font-weight: 800;
    line-height: 1.08;
    color: #fff0dc;
}

.hero-editorial-tagline {
    margin: 0;
    font-size: 11.5px;
    line-height: 1.5;
    color: rgba(255, 240, 220, 0.85);
    white-space: pre-line;
}

.hero-editorial-pills {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 4px;
}

.hero-editorial-pills span {
    padding: 5px 10px;
    border-radius: 999px;
    font-size: 10px;
    font-weight: 700;
}

.hero-editorial-pills .is-solid {
    background: #fff0dc;
    color: #790b13;
}

.hero-editorial-pills .is-ghost {
    border: 1px solid rgba(255, 240, 220, 0.35);
    color: #fff0dc;
}

.pv-cream-section {
    padding: 14px;
    background: #fff0dc;
    color: #4a0b10;
    border: 1px solid rgba(121, 11, 19, 0.14);
}

.pv-manifesto-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
}

.studio-preview-viewport.is-mobile .pv-manifesto-grid {
    grid-template-columns: 1fr;
}

.pv-manifesto-card {
    padding: 11px;
    border-radius: 8px;
    background: #790b13;
    color: #fff0dc;
}

.pv-manifesto-quote {
    font-size: 15px;
    font-weight: 800;
    line-height: 1.15;
    margin-bottom: 6px;
}

.pv-manifesto-quote em {
    display: block;
    font-style: italic;
    font-weight: 500;
}

.pv-manifesto-card p {
    margin: 0;
    font-size: 10.5px;
    line-height: 1.45;
    color: rgba(255, 240, 220, 0.85);
}

.pv-about-copy small {
    font-size: 9px;
    font-weight: 800;
    letter-spacing: 0.1em;
    color: #790b13;
}

.pv-about-copy h4 {
    margin: 3px 0 5px;
    font-size: 13px;
    line-height: 1.25;
    white-space: pre-line;
    color: #4a0b10;
}

.pv-about-copy p {
    margin: 0;
    font-size: 10.5px;
    line-height: 1.45;
    color: #6b2429;
}

.pv-quote-banner {
    padding: 14px 16px;
    background: #69080f;
    color: #fff0dc;
}

.pv-quote-banner blockquote {
    margin: 0;
    font-size: 12px;
    font-style: italic;
    line-height: 1.5;
}

.crimson-preview-shell {
    border-radius: 10px;
    overflow: hidden;
    background: #5a070d;
    color: #fff0dc;
}

.crimson-preview-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    flex-wrap: wrap;
    padding: 12px 14px;
    background: #69080f;
    border-bottom: 1px solid rgba(255, 240, 220, 0.14);
    border-radius: 0;
}

.crimson-preview-brand {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    min-width: 0;
}

.crimson-preview-logo {
    width: 26px;
    height: 26px;
    object-fit: contain;
    border-radius: 6px;
    background: #fff0dc;
    padding: 2px;
}

.crimson-preview-brand strong {
    display: block;
    font-size: 11.5px;
    letter-spacing: 0.1em;
    color: #fff0dc;
}

.pv-tagline-sub {
    display: block;
    font-size: 9px;
    color: rgba(255, 240, 220, 0.72);
}

.crimson-preview-cta {
    padding: 4px 9px;
    border-radius: 999px;
    background: #fff0dc;
    color: #69080f;
    font-size: 10px;
    font-weight: 700;
}

.crimson-preview-footer {
    padding: 14px;
    display: grid;
    gap: 10px;
}

.pv-subblock {
    padding: 4px;
}

.crimson-preview-desc {
    margin: 0;
    font-size: 11.5px;
    line-height: 1.5;
    color: rgba(255, 240, 220, 0.88);
}

.crimson-preview-meta {
    display: grid;
    grid-template-columns: 1fr;
    gap: 6px;
    padding: 10px 12px;
    border-radius: 8px;
    background: rgba(255, 240, 220, 0.08);
    border: 1px solid rgba(255, 240, 220, 0.16);
    font-size: 11px;
    color: #fff0dc;
}

.crimson-preview-meta span {
    display: inline-flex;
    align-items: center;
    gap: 7px;
}

.crimson-preview-foot-bar {
    display: flex;
    flex-direction: column;
    gap: 6px;
    padding: 8px 10px;
    border-top: 1px solid rgba(255, 240, 220, 0.14);
    font-size: 10.5px;
    color: rgba(255, 240, 220, 0.78);
}

.pv-social-pills {
    display: flex;
    gap: 6px;
    flex-wrap: wrap;
}

.pv-social-pills span {
    padding: 2px 8px;
    border-radius: 999px;
    background: rgba(255, 240, 220, 0.14);
    color: #fff0dc;
    font-size: 10px;
    font-weight: 600;
}

/* About Preview Details */
.pv-about-hero {
    padding: 15px;
    background: #790b13;
    color: #fff0dc;
}

.pv-about-hero small {
    display: block;
    font-size: 9px;
    letter-spacing: 0.1em;
    opacity: 0.8;
}

.pv-about-hero h4 {
    margin: 4px 0 6px;
    font-size: 18px;
    color: #fff0dc;
}

.pv-about-hero > p {
    margin: 0 0 10px;
    font-size: 11px;
    line-height: 1.45;
    opacity: 0.88;
}

.pv-dossier-mini {
    padding: 10px;
    border-radius: 8px;
    background: rgba(255, 240, 220, 0.1);
}

.pv-dossier-mini strong {
    display: block;
    font-size: 11.5px;
    margin-bottom: 4px;
}

.pv-dossier-mini p {
    margin: 0 0 8px;
    font-size: 10.5px;
    line-height: 1.4;
    opacity: 0.85;
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.pv-dossier-pill {
    padding: 7px 9px;
    border-radius: 6px;
    background: #fff0dc;
    color: #790b13;
    font-size: 10px;
}

.pv-dossier-pill b {
    display: block;
}

.pv-phil-title {
    font-size: 13px;
    font-weight: 700;
    color: #790b13;
    margin-bottom: 4px;
}

.pv-phil-summary {
    margin: 0 0 8px;
    font-size: 11px;
    line-height: 1.45;
    color: #5e1b20;
}

.pv-phil-points {
    margin: 0;
    padding-left: 16px;
    font-size: 10.5px;
    line-height: 1.5;
    color: #4a0b10;
}

.pv-timeline {
    display: grid;
    gap: 8px;
}

.pv-timeline-item {
    padding-left: 10px;
    border-left: 2px solid #790b13;
}

.pv-timeline-item b {
    display: block;
    font-size: 9.5px;
    color: #790b13;
}

.pv-timeline-item strong {
    display: block;
    font-size: 11.5px;
    color: #3d090d;
}

.pv-timeline-item small {
    display: block;
    font-size: 10.5px;
    color: #6b2429;
}

.pv-faq-list {
    display: grid;
    gap: 7px;
}

.pv-faq-item {
    padding: 8px 10px;
    border-radius: 7px;
    background: rgba(121, 11, 19, 0.06);
}

.pv-faq-item strong {
    display: block;
    font-size: 11px;
    color: #790b13;
    margin-bottom: 2px;
}

.pv-faq-item small {
    display: block;
    font-size: 10.5px;
    color: #5e1b20;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.pv-cta-title {
    font-size: 14px;
    font-weight: 700;
    white-space: pre-line;
    margin-bottom: 4px;
}

.pv-cta-desc {
    margin: 0;
    font-size: 11px;
    opacity: 0.86;
}

/* Responsive */
@media (max-width: 1260px) {
    .studio-workspace {
        grid-template-columns: 205px minmax(0, 1fr);
    }

    .studio-preview-col {
        position: static;
        grid-column: 1 / -1;
    }

    .studio-preview-viewport {
        max-height: none;
    }
}

@media (max-width: 900px) {
    .studio-page-tabs {
        grid-template-columns: 1fr;
    }

    .studio-workspace {
        grid-template-columns: 1fr;
    }

    .studio-outline {
        position: static;
    }
}
</style>
